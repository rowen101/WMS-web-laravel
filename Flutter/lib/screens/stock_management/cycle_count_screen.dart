import 'dart:convert';

import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

class CycleCountScreen extends StatefulWidget {
  const CycleCountScreen({super.key});

  @override
  State<CycleCountScreen> createState() => _CycleCountScreenState();
}

class _CycleCountScreenState extends State<CycleCountScreen> {
  final FetchApi _fetchApi = FetchApi();
  final TextEditingController _labelController = TextEditingController();
  final TextEditingController _qtyController = TextEditingController();

  bool _isLoading = false;
  Map<String, dynamic>? _result;

  @override
  void initState() {
    super.initState();
  }

  dynamic _decodeJsonBody(String body) {
    final trimmed = body.trim();
    if (trimmed.isEmpty) return null;
    try {
      return json.decode(trimmed);
    } catch (_) {
      final startIndex = trimmed.indexOf('{');
      final endIndex = trimmed.lastIndexOf('}');
      if (startIndex != -1 && endIndex != -1 && endIndex > startIndex) {
        final jsonString = trimmed.substring(startIndex, endIndex + 1);
        return json.decode(jsonString);
      }
      rethrow;
    }
  }

  String _formatQty(dynamic qty) {
    if (qty == null) return '';
    final n = double.tryParse(qty.toString());
    if (n == null) return qty.toString();
    if (n % 1 == 0) return n.toInt().toString();
    return n.toString();
  }

  void _showMessage(String message, {Color? backgroundColor}) {
    final messenger = ScaffoldMessenger.maybeOf(context);
    messenger?.showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: backgroundColor,
      ),
    );
  }

  Future<void> _scanLabel() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (!mounted || result == null || result.trim().isEmpty) return;
    _labelController.text = result.trim();
    await _searchLabel();
  }

  Future<void> _searchLabel() async {
    final label = _labelController.text.trim();
    if (label.isEmpty) return;

    setState(() => _isLoading = true);
    try {
      final response = await _fetchApi.get(
        '/inventory/cyclecountsearch?labelno=${Uri.encodeComponent(label)}',
      );
      if (response.statusCode == 200) {
        final decoded = _decodeJsonBody(response.body.toString());
        if (decoded is Map<String, dynamic>) {
          setState(() {
            _result = decoded;
            _qtyController.text = _formatQty(decoded['quantity']);
          });
        } else {
          setState(() {
            _result = null;
            _qtyController.text = '';
          });
          _showMessage('Invalid response format');
        }
      } else {
        String message = 'Label not found';
        try {
          final decoded = _decodeJsonBody(response.body.toString());
          if (decoded is Map && decoded['message'] != null) {
            message = decoded['message'].toString();
          }
        } catch (_) {}
        setState(() {
          _result = null;
          _qtyController.text = '';
        });
        _showMessage(message);
      }
    } catch (e) {
      setState(() {
        _result = null;
        _qtyController.text = '';
      });
      _showMessage('Error searching label: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  bool _isQuantityEqual() {
    if (_result == null) return false;
    final currentQty = double.tryParse(_result!['quantity']?.toString() ?? '');
    final countedQty = double.tryParse(_qtyController.text.trim());
    return currentQty != null && countedQty != null && currentQty == countedQty;
  }

  Future<void> _updateCycleCount() async {
    if (_result == null) {
      _showMessage('Search label first');
      return;
    }
    final qty = double.tryParse(_qtyController.text.trim());
    if (qty == null) {
      _showMessage('Enter valid quantity');
      return;
    }

    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Confirm'),
        content: const Text('Do you want to update cycle count quantity?'),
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

    if (confirm != true) return;

    final inventoryId =
        int.tryParse(_result!['inventory_id']?.toString() ?? '');
    final warehouseId =
        int.tryParse(_result!['warehouse_id']?.toString() ?? '');
    if (inventoryId == null || warehouseId == null) {
      _showMessage('Invalid inventory data');
      return;
    }

    setState(() => _isLoading = true);
    try {
      final payload = json.encode({
        'inventory_id': inventoryId,
        'warehouse_id': warehouseId,
        'quantity': qty,
      });

      final response =
          await _fetchApi.post('/inventory/cyclecountupdate', payload);
      if (response.statusCode >= 200 && response.statusCode < 300) {
        _showMessage('Cycle count updated', backgroundColor: Colors.green);
        await _searchLabel();
      } else {
        String message = 'Failed to update (${response.statusCode})';
        try {
          final decoded = _decodeJsonBody(response.body.toString());
          if (decoded is Map) {
            if (decoded['message'] != null) {
              message = decoded['message'].toString();
            }
            if (decoded['error'] != null) {
              message = '$message: ${decoded['error']}';
            }
          }
        } catch (_) {}
        _showMessage(message);
      }
    } catch (e) {
      _showMessage('Error updating cycle count: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Cycle Count'),
      ),
      body: Stack(
        children: [
          SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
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
                          controller: _labelController,
                          decoration: const InputDecoration(
                            hintText: 'Enter / Scan Label no.',
                            border: InputBorder.none,
                          ),
                          textInputAction: TextInputAction.search,
                          onSubmitted: (_) => _searchLabel(),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.qr_code_scanner),
                        onPressed: _scanLabel,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                if (_result != null) ...[
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _result!['labelno']?.toString() ?? '',
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          const SizedBox(height: 6),
                          Text(
                            '${_result!['itemcode'] ?? ''} - ${_result!['description'] ?? ''}',
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Location: ${_result!['loccode'] ?? ''} (${_result!['locationtype'] ?? ''})',
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Current Qty: ${_formatQty(_result!['quantity'])} ${_result!['quantityuom'] ?? ''}',
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  const Text('Counted Quantity'),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _qtyController,
                    keyboardType:
                        const TextInputType.numberWithOptions(decimal: true),
                    onChanged: (value) {
                      setState(() {});
                    },
                    decoration: InputDecoration(
                      filled: true,
                      fillColor:
                          isDarkMode ? Colors.grey[800] : Colors.grey[100],
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(8),
                        borderSide: BorderSide.none,
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _isLoading || _isQuantityEqual()
                          ? null
                          : _updateCycleCount,
                      style: ElevatedButton.styleFrom(
                        backgroundColor:
                            _isQuantityEqual() ? Colors.grey : Colors.blue,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                      ),
                      child: Text(_isQuantityEqual() ? 'No Changes' : 'Update'),
                    ),
                  ),
                ],
                const SizedBox(height: 80),
              ],
            ),
          ),
          if (_isLoading)
            const Positioned.fill(
              child: ColoredBox(
                color: Color.fromRGBO(0, 0, 0, 0.15),
                child: Center(child: CircularProgressIndicator()),
              ),
            ),
        ],
      ),
    );
  }

  @override
  void dispose() {
    _labelController.dispose();
    _qtyController.dispose();
    super.dispose();
  }
}

// Add the SimpleScannerScreen class at the bottom of the file
class SimpleScannerScreen extends StatefulWidget {
  const SimpleScannerScreen({super.key});

  @override
  State<SimpleScannerScreen> createState() => _SimpleScannerScreenState();
}

class _SimpleScannerScreenState extends State<SimpleScannerScreen> {
  void _handleBarcode(BarcodeCapture barcodes) {
    if (mounted) {
      final barcode = barcodes.barcodes.firstOrNull;
      if (barcode != null && barcode.displayValue != null) {
        Navigator.pop(context, barcode.displayValue);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Scan Barcode')),
      backgroundColor: Colors.black,
      body: Stack(
        children: [
          MobileScanner(
            onDetect: _handleBarcode,
          ),
          Align(
            alignment: Alignment.bottomCenter,
            child: Container(
              alignment: Alignment.center,
              height: 100,
              color: const Color.fromRGBO(0, 0, 0, 0.4),
              child: const Text(
                'Point camera at a barcode',
                style: TextStyle(color: Colors.white),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
