import 'dart:convert';

import 'package:app/providers/auth_provider.dart';
import 'package:app/screens/inbound/batch_label/batch_info.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

class StockTransfer extends StatefulWidget {
  const StockTransfer({super.key});

  @override
  State<StockTransfer> createState() => _StockTransferState();
}

class _StockTransferState extends State<StockTransfer> {
  final FetchApi _fetchApi = FetchApi();
  final TextEditingController _labelController = TextEditingController();

  bool _isLoading = false;
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _fetchItems());
  }

  @override
  void dispose() {
    _labelController.dispose();
    super.dispose();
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

  Future<void> _fetchItems() async {
    setState(() => _isLoading = true);
    try {
      final response = await _fetchApi.get('/movement/stock-transfer/pending');
      if (response.statusCode == 200) {
        final decoded = json.decode(response.body.toString());
        final list = decoded is List ? decoded : <dynamic>[];
        setState(() {
          _items = list
              .whereType<Map>()
              .map((e) => e.cast<String, dynamic>())
              .toList();
        });
      } else {
        final map = _tryDecodeMap(response.body.toString());
        final message = map?['message']?.toString();
        _showMessage(
          message?.isNotEmpty == true
              ? message!
              : 'Failed to load (${response.statusCode})',
        );
      }
    } catch (e) {
      _showMessage('Error loading items: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _labelController.text.trim().toLowerCase();
    if (q.isEmpty) return _items;
    return _items.where((item) {
      final label = item['labelno']?.toString().toLowerCase() ?? '';
      return label.contains(q);
    }).toList();
  }

  Future<void> _scanLabel() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );
    if (!mounted) return;
    if (result == null || result.trim().isEmpty) return;
    setState(() => _labelController.text = result.trim());

    final match = _items.firstWhere(
      (i) => (i['labelno']?.toString() ?? '').trim() == result.trim(),
      orElse: () => <String, dynamic>{},
    );
    if (match.isNotEmpty) {
      final ok = await Navigator.push<bool>(
        context,
        MaterialPageRoute(
          builder: (context) => StockTransferConfirmDetailScreen(item: match),
        ),
      );
      if (ok == true && mounted) {
        await _fetchItems();
      }
    } else {
      _showMessage('Label not found in list');
    }
  }

  String _qtyText(dynamic qty) {
    if (qty == null) return '';
    final n = num.tryParse(qty.toString());
    if (n == null) return qty.toString();
    if (n % 1 == 0) return n.toInt().toString();
    return n.toString();
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    final items = _filteredItems;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Stock Transfer Confirmation'),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _isLoading ? null : _fetchItems,
          ),
        ],
      ),
      body: Stack(
        children: [
          Column(
            children: [
              Container(
                padding: const EdgeInsets.all(12),
                child: Container(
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
                            hintText: 'Enter label / scan label',
                            border: InputBorder.none,
                          ),
                          textInputAction: TextInputAction.search,
                          onSubmitted: (_) => setState(() {}),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.qr_code_scanner),
                        onPressed: _scanLabel,
                      ),
                    ],
                  ),
                ),
              ),
              Expanded(
                child: items.isEmpty
                    ? const Center(child: Text('No items to confirm'))
                    : ListView.builder(
                        padding: const EdgeInsets.all(12),
                        itemCount: items.length,
                        itemBuilder: (context, index) {
                          final item = items[index];
                          return Card(
                            child: ListTile(
                              title: Text(
                                item['labelno']?.toString() ?? '',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              subtitle: Text(
                                '${item['itemcode'] ?? ''} - ${item['description'] ?? ''}\n'
                                'Qty: ${_qtyText(item['moveqty'])} ${item['moveuom'] ?? ''}\n'
                                'Location To: ${item['locationto'] ?? ''}\n'
                                'Location Type: ${item['locationtotype'] ?? ''}\n'
                               
                              ),
                              trailing: const Icon(Icons.chevron_right),
                              onTap: () async {
                                final ok = await Navigator.push<bool>(
                                  context,
                                  MaterialPageRoute(
                                    builder: (context) =>
                                        StockTransferConfirmDetailScreen(
                                            item: item),
                                  ),
                                );
                                if (ok == true && mounted) {
                                  await _fetchItems();
                                }
                              },
                            ),
                          );
                        },
                      ),
              ),
            ],
          ),
          if (_isLoading)
            const Positioned.fill(
              child: ColoredBox(
                color: Color.fromRGBO(0, 0, 0, 0.12),
                child: Center(child: CircularProgressIndicator()),
              ),
            ),
        ],
      ),
    );
  }
}

class StockTransferConfirmDetailScreen extends StatefulWidget {
  final Map<String, dynamic> item;
  const StockTransferConfirmDetailScreen({super.key, required this.item});

  @override
  State<StockTransferConfirmDetailScreen> createState() =>
      _StockTransferConfirmDetailScreenState();
}

class _StockTransferConfirmDetailScreenState
    extends State<StockTransferConfirmDetailScreen> {
  final FetchApi _fetchApi = FetchApi();
  final TextEditingController _locationController = TextEditingController();

  bool _isLoading = false;
  bool _locationVerified = false;
  int? _expectedLocationId;
  String _expectedLocationCode = '';
  String _expectedLocationType = '';
  String _movementCode = '';

  @override
  void initState() {
    super.initState();
    _expectedLocationCode = _normalize(widget.item['locationto']?.toString());
    _expectedLocationId =
        int.tryParse(widget.item['locationto_id']?.toString() ?? '');
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _resolveExpectedLocationId();
    });
    _expectedLocationType = widget.item['locationtotype']?.toString() ?? '';
    _movementCode = widget.item['movementcode']?.toString() ?? '';
  }

  @override
  void dispose() {
    _locationController.dispose();
    super.dispose();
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

  String _normalize(String? v) => (v ?? '').trim().toUpperCase();

  Future<void> _resolveExpectedLocationId() async {
    if (!mounted) return;
    if (_expectedLocationId != null) return;
    if (_expectedLocationCode.isEmpty) return;

    try {
      final response = await _fetchApi.get(
        '/putaway/location-id?loccode=${Uri.encodeComponent(_expectedLocationCode)}',
      );
      if (!mounted) return;
      if (response.statusCode == 200) {
        final map = _tryDecodeMap(response.body.toString());
        final id = int.tryParse(map?['id']?.toString() ?? '');
        if (id != null) {
          setState(() => _expectedLocationId = id);
        }
      }
    } catch (_) {}
  }

  Future<void> _scanLocation() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (!mounted) return;
    if (result == null || result.trim().isEmpty) return;

    _locationController.text = result.trim();
    await _verifyLocation(result.trim());
  }

  Future<void> _verifyLocation(String input) async {
    final expectedId = _expectedLocationId;
    final expectedCode = _expectedLocationCode;
    final inputCode = _normalize(input);

    if (inputCode.isEmpty) return;

    if (expectedId == null) {
      final ok = expectedCode.isNotEmpty && expectedCode == inputCode;
      setState(() => _locationVerified = ok);
      if (!ok) {
        _showMessage(
          'Location not match ',
          backgroundColor: Colors.red,
        );
      } else {
        _showMessage('Location verified', backgroundColor: Colors.green);
      }
      return;
    }

    setState(() {
      _isLoading = true;
      _locationVerified = false;
    });
    try {
      final response = await _fetchApi.get(
        '/location/location-id?loccode=${Uri.encodeComponent(inputCode)}',
      );
      if (response.statusCode == 200) {
        final map = _tryDecodeMap(response.body.toString());
        final actualId = int.tryParse(map?['id']?.toString() ?? '');
        final ok = actualId != null && actualId == expectedId;
        if (mounted) {
          setState(() => _locationVerified = ok);
          if (!ok) {
            _showMessage(
              'Location not match',
              backgroundColor: Colors.red,
            );
          } else {
            _showMessage('Location verified', backgroundColor: Colors.green);
          }
        }
      } else {
        final map = _tryDecodeMap(response.body.toString());
        final msg = map?['message']?.toString();
        _showMessage(
          msg?.isNotEmpty == true
              ? msg!
              : 'Invalid location (${response.statusCode})',
          backgroundColor: Colors.red,
        );
      }
    } catch (e) {
      _showMessage('Error: $e', backgroundColor: Colors.red);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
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

  String _qtyText(dynamic qty) {
    if (qty == null) return '';
    final n = num.tryParse(qty.toString());
    if (n == null) return qty.toString();
    if (n % 1 == 0) return n.toInt().toString();
    return n.toString();
  }

  Future<void> _confirmSave() async {
    if (!_locationVerified) return;

    // Check if movementcode exists
    final movementCode = widget.item['movementcode']?.toString().trim() ?? '';
    if (movementCode.isEmpty) {
      _showMessage('Movement code is missing', backgroundColor: Colors.red);
      return;
    }

    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Confirm'),
        content: const Text('Do you want to confirm stock transfer?'),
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
    if (!mounted) return;

    final auth = Provider.of<AuthProvider>(context, listen: false);
    final currentUser = (auth.username ?? 'API').toString();

    final batchItem = <String, dynamic>{
      'warehouse_id': widget.item['warehouse_id'],
      'createdby': currentUser,
      'movementcode': movementCode,
      'labelno': widget.item['labelno'] ?? '',
      'loccode': _normalize(_locationController.text),
      'inventorystatus': widget.item['inventorystatus'] ?? ''
    };

    setState(() => _isLoading = true);
    try {
      final payload = json.encode({
        'batch_items': [batchItem]
      });
      final response =
          await _fetchApi.post('/movement/stock-transfer/confirm', payload);
      if (response.statusCode >= 200 && response.statusCode < 300) {
        final map = _tryDecodeMap(response.body.toString()) ?? {};
        final msg = map['success']?.toString() ?? 'Confirmed';
        _showMessage(msg, backgroundColor: Colors.green);
        if (mounted) Navigator.pop(context, true);
      } else {
        final map = _tryDecodeMap(response.body.toString());
        final msg = map?['error']?.toString() ??
            map?['message']?.toString() ??
            'Failed (${response.statusCode})';
        _showMessage(msg, backgroundColor: Colors.red);
      }
    } catch (e) {
      _showMessage('Error: $e', backgroundColor: Colors.red);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    final expectedLoc = _expectedLocationCode;

    return Scaffold(
      appBar: AppBar(title: const Text('Stock Transfer Confirm')),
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
                        Text(
                          widget.item['labelno']?.toString() ?? '',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          '${widget.item['itemcode'] ?? ''} - ${widget.item['description'] ?? ''}',
                        ),
                        const SizedBox(height: 8),
                        Text(
                          'Qty: ${_qtyText(widget.item['moveqty'])} ${widget.item['moveuom'] ?? ''}',
                        ),
                        const SizedBox(height: 8),
                        Text('Location To: $expectedLoc'),
                        if (_expectedLocationId != null) ...[
                          const SizedBox(height: 6),
                          Text('Location ID: $_expectedLocationId'),
                        ],
                        Text('Location Type: $_expectedLocationType'),
                        Text('Movement Code: $_movementCode'),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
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
                          onSubmitted: _verifyLocation,
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.qr_code_scanner),
                        onPressed: _scanLocation,
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 90),
              ],
            ),
          ),
          Align(
            alignment: Alignment.bottomCenter,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              color: Theme.of(context).scaffoldBackgroundColor,
              child: SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed:
                      _isLoading || !_locationVerified ? null : _confirmSave,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color.fromARGB(255, 15, 148, 20),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  child: const Text('Confirm'),
                ),
              ),
            ),
          ),
          if (_isLoading)
            const Positioned.fill(
              child: ColoredBox(
                color: Color.fromRGBO(0, 0, 0, 0.12),
                child: Center(child: CircularProgressIndicator()),
              ),
            ),
        ],
      ),
    );
  }
}
