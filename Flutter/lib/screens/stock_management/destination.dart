import 'dart:convert';

import 'package:app/models/movement_model.dart';
import 'package:app/providers/auth_provider.dart';
import 'package:app/screens/inbound/batch_label/batch_info.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

class DestinationScreen extends StatefulWidget {
  final MovementItem item;
  final String type; // PA, ST, SI, STL, STB

  const DestinationScreen({super.key, required this.item, required this.type});

  @override
  State<DestinationScreen> createState() => _DestinationScreenState();
}

class _DestinationScreenState extends State<DestinationScreen> {
  final FetchApi _fetchApi = FetchApi();
  final TextEditingController _locationController = TextEditingController();
  final TextEditingController _batchLabelController = TextEditingController();
  final TextEditingController _transferQtyController =
      TextEditingController(text: '0');

  bool _isLoading = false;
  Map<String, dynamic>? _destinationLocation;
  Map<String, dynamic>? _targetBatch;

  String get _movementCode {
    // Convert STL and STB to ST for movement code
    if (widget.type == 'STL' || widget.type == 'STB') {
      return 'ST';
    }
    return widget.type;
  }

  Map<String, dynamic>? _tryDecodeMap(String body) {
    final trimmed = body.trim();
    if (trimmed.isEmpty) return null;
    try {
      final decoded = json.decode(trimmed);
      return decoded is Map<String, dynamic> ? decoded : null;
    } catch (_) {
      final startIndex = trimmed.indexOf('{');
      final endIndex = trimmed.lastIndexOf('}');
      if (startIndex != -1 && endIndex != -1 && endIndex > startIndex) {
        try {
          final jsonString = trimmed.substring(startIndex, endIndex + 1);
          final decoded = json.decode(jsonString);
          return decoded is Map<String, dynamic> ? decoded : null;
        } catch (_) {
          return null;
        }
      }
      return null;
    }
  }

  void _showMessage(String message) {
    final messenger = ScaffoldMessenger.maybeOf(context);
    messenger?.showSnackBar(SnackBar(
      content: Text(message),
      backgroundColor: Colors.redAccent,
      duration: const Duration(seconds: 4),
    ));
  }

  Future<void> _scanLocation() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (!mounted) return;
    if (result == null) return;

    _locationController.text = result;
    await _lookupLocation(result);
  }

  Future<void> _scanBatch() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (!mounted) return;
    if (result == null) return;

    _batchLabelController.text = result;
    await _lookupBatch(result);
  }

  Future<void> _lookupLocation(String loccode) async {
    if (loccode.trim().isEmpty) return;

    // Check if location is the same as current location
    if (loccode.trim().toUpperCase() ==
        (widget.item.locCode?.toUpperCase() ?? '')) {
      _showMessage('Cannot transfer to the same location');
      return;
    }

    setState(() => _isLoading = true);
    try {
      final response = await _fetchApi.get(
          '/location/location-id?loccode=${Uri.encodeComponent(loccode.trim())}');
      if (response.statusCode == 200) {
        final data = _tryDecodeMap(response.body.toString());
        if (data == null) {
          _showMessage('Invalid server response');
        } else {
          setState(() {
            _destinationLocation = data;
          });
        }
      } else {
        final data = _tryDecodeMap(response.body.toString());
        final message = data?['message']?.toString();
        if (response.statusCode == 401) {
          _showMessage('Session expired. Please login again.');
        } else {
          _showMessage(message?.isNotEmpty == true
              ? message!
              : 'Invalid location (${response.statusCode})');
        }
      }
    } catch (e) {
      _showMessage('Error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _lookupBatch(String labelNo) async {
    if (labelNo.trim().isEmpty) return;

    // Check if batch is the same as current batch
    if (labelNo.trim().toUpperCase() ==
        (widget.item.labelNo?.toUpperCase() ?? '')) {
      _showMessage('Cannot transfer to the same batch label');
      return;
    }

    setState(() => _isLoading = true);
    try {
      final response = await _fetchApi.get(
          '/movement/search-batches?search=${Uri.encodeComponent(labelNo.trim())}&itemCode=${Uri.encodeComponent(widget.item.itemCode)}&quantityUom=${Uri.encodeComponent(widget.item.quantityUom)}&excludeLabel=${Uri.encodeComponent(widget.item.labelNo)}');
      if (response.statusCode == 200) {
        final data = json.decode(response.body.toString());
        if (data is List && data.isNotEmpty) {
          setState(() {
            _targetBatch = data[0];
          });
        } else {
          _showMessage('No matching batch found');
        }
      } else {
        final data = _tryDecodeMap(response.body.toString());
        final message = data?['message']?.toString();
        if (response.statusCode == 401) {
          _showMessage('Session expired. Please login again.');
        } else {
          _showMessage(message?.isNotEmpty == true
              ? message!
              : 'Invalid batch (${response.statusCode})');
        }
      }
    } catch (e) {
      _showMessage('Error: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _confirmSave() async {
    if (widget.type == 'STB' && _targetBatch == null) return;
    if (widget.type != 'STB' && _destinationLocation == null) return;

    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Confirm'),
        content: const Text('Do you want to confirm this movement?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('No'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Yes'),
          ),
        ],
      ),
    );

    if (ok != true) return;

    final auth = Provider.of<AuthProvider>(context, listen: false);
    final currentUser = (auth.username ?? 'API').toString();

    setState(() => _isLoading = true);
    try {
      final moveQty = (widget.type == 'STL' || widget.type == 'STB')
          ? double.tryParse(_transferQtyController.text) ?? widget.item.quantity
          : widget.item.quantity;

      final locationToId = widget.type == 'STB'
          ? _targetBatch!['location_id']
          : _destinationLocation!['id'];

      final payload = json.encode({
        'warehouse_id': widget.item.warehouseId,
        'inventory_id': widget.item.inventoryId,
        'locationto_id': locationToId,
        'movementcode': _movementCode,
        'moveqty': moveQty,
        'moveuom': widget.item.quantityUom,
        'moveupdatetime': DateTime.now().toIso8601String(),
        'movedby': currentUser,
        'createdby': currentUser,
        'receiptdetail_id': widget.item.receiptDetailId,
        'lotnum': widget.item.lotNum,
        'expirydate': widget.item.expiryDate?.toIso8601String(),
        'manufacturingdate': widget.item.manufacturingDate?.toIso8601String(),
        'issuancedetail_id': 0,
        'transaction_id': 0,
        'picklist_id': 0,
        'inventorystatus': widget.item.inventoryStatus,
        'labelto_id': widget.type == 'STL' ? 0 : widget.item.labelId,
        'processingtype': 'Mobile',
        'status': 'O',
      });

      final response = await _fetchApi.post('/movement/store', payload);
      final sc = response.statusCode;
      if (sc >= 200 && sc < 300) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Movement saved successfully')),
          );
          Navigator.pop(context, true);
        }
      } else {
        final data = _tryDecodeMap(response.body.toString());
        final message = data?['message']?.toString();
        if (sc == 401) {
          throw Exception('Session expired. Please login again.');
        }
        throw Exception(
          message?.isNotEmpty == true
              ? message!
              : 'Failed to save movement ($sc)',
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  String _formatQty(double qty) {
    if (qty % 1 == 0) return qty.toInt().toString();
    return qty.toString();
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Destination'),
        backgroundColor: const Color.fromARGB(255, 15, 148, 20),
        foregroundColor: Colors.white,
      ),
      body: Stack(
        children: [
          SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(widget.item.labelNo,
                            style: const TextStyle(
                                fontSize: 18, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 8),
                        Text(
                            '${widget.item.itemCode} - ${widget.item.description}'),
                        const SizedBox(height: 8),
                        Text(
                            'Qty: ${_formatQty(widget.item.quantity)} ${widget.item.quantityUom}'),
                        const SizedBox(height: 4),
                        Text(
                            'Location From: ${widget.item.locCode ?? widget.item.locationId}'),
                        const SizedBox(height: 4),
                        Text(
                            'Location Type: ${widget.item.locationType ?? ''}'),
                        if (widget.item.lotNum != null &&
                            widget.item.lotNum!.trim().isNotEmpty) ...[
                          const SizedBox(height: 4),
                          Text('Lot: ${widget.item.lotNum}'),
                        ],
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                if (widget.type == 'STB') ...[
                  if (_targetBatch == null) ...[
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      decoration: BoxDecoration(
                        color: isDarkMode ? Colors.grey[800] : Colors.grey[200],
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _batchLabelController,
                              decoration: const InputDecoration(
                                hintText: 'Enter batch label / scan batch',
                                border: InputBorder.none,
                              ),
                              textInputAction: TextInputAction.search,
                              onSubmitted: _lookupBatch,
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.qr_code_scanner),
                            onPressed: _scanBatch,
                          ),
                        ],
                      ),
                    ),
                  ] else ...[
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(_targetBatch!['labelno']?.toString() ?? '',
                                style: const TextStyle(
                                    fontSize: 18, fontWeight: FontWeight.bold)),
                            const SizedBox(height: 6),
                            Text(
                                '${_targetBatch!['itemcode']?.toString() ?? ''} - ${_targetBatch!['description']?.toString() ?? ''}'),
                            const SizedBox(height: 6),
                            Text(
                                'Qty: ${_formatQty(_targetBatch!['quantity'] ?? 0)} ${_targetBatch!['quantityuom']?.toString() ?? ''}'),
                            const SizedBox(height: 6),
                            Text(
                                'Location: ${_targetBatch!['loccode']?.toString() ?? ''}'),
                            const SizedBox(height: 12),
                            TextField(
                              controller: _transferQtyController,
                              keyboardType:
                                  const TextInputType.numberWithOptions(
                                      decimal: true),
                              decoration: const InputDecoration(
                                labelText: 'Transfer Qty',
                                border: OutlineInputBorder(),
                                hintText: '0',
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ] else ...[
                  if (_destinationLocation == null) ...[
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12),
                      decoration: BoxDecoration(
                        color: isDarkMode ? Colors.grey[800] : Colors.grey[200],
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: TextField(
                              controller: _locationController,
                              decoration: const InputDecoration(
                                hintText: 'Enter location / scan location',
                                border: InputBorder.none,
                              ),
                              textInputAction: TextInputAction.search,
                              onSubmitted: _lookupLocation,
                            ),
                          ),
                          IconButton(
                            icon: const Icon(Icons.qr_code_scanner),
                            onPressed: _scanLocation,
                          ),
                        ],
                      ),
                    ),
                  ] else ...[
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                                _destinationLocation!['loccode']?.toString() ??
                                    '',
                                style: const TextStyle(
                                    fontSize: 18, fontWeight: FontWeight.bold)),
                            const SizedBox(height: 6),
                            Text(
                                'Location Type: ${_destinationLocation!['locationtype']?.toString() ?? ''}'),
                            const SizedBox(height: 6),
                            Text(
                                'Batch Capacity: ${_destinationLocation!['batchcapacity']?.toString() ?? ''}'),
                            const SizedBox(height: 6),
                            Text(
                                'Inventory Count: ${_destinationLocation!['inventory_count']?.toString() ?? ''}'),
                            if (widget.type == 'STL') ...[
                              const SizedBox(height: 12),
                              TextField(
                                controller: _transferQtyController,
                                keyboardType:
                                    const TextInputType.numberWithOptions(
                                        decimal: true),
                                decoration: const InputDecoration(
                                  labelText: 'Transfer Qty',
                                  border: OutlineInputBorder(),
                                  hintText: '0',
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ],
                ],
                const SizedBox(height: 80),
              ],
            ),
          ),
          if (_destinationLocation != null || _targetBatch != null)
            Align(
              alignment: Alignment.bottomCenter,
              child: Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                color: Theme.of(context).scaffoldBackgroundColor,
                child: Row(
                  children: [
                    Expanded(
                      child: TextButton(
                        onPressed: () {
                          setState(() {
                            _destinationLocation = null;
                            _targetBatch = null;
                            _locationController.clear();
                            _batchLabelController.clear();
                          });
                        },
                        child: const Text('Cancel'),
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: _isLoading ? null : _confirmSave,
                        style: ElevatedButton.styleFrom(
                          backgroundColor:
                              const Color.fromARGB(255, 15, 148, 20),
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 14),
                        ),
                        child: const Text('Confirm'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          if (_isLoading)
            const Positioned.fill(
              child: IgnorePointer(
                child: Center(child: CircularProgressIndicator()),
              ),
            ),
        ],
      ),
    );
  }
}
