import 'package:flutter/material.dart';
import 'dart:convert';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:app/utils/fetch_api.dart';

class BatchInfo extends StatefulWidget {
  const BatchInfo({super.key});

  @override
  State<BatchInfo> createState() => _BatchInfoState();
}

class _BatchInfoState extends State<BatchInfo> {
  final FetchApi _fetchApi = FetchApi();
  final TextEditingController _labelController = TextEditingController();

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
        '/batch/get-batch-info?labelno=${Uri.encodeComponent(label)}',
      );
      
      if (response.statusCode == 200) {
        final decoded = _decodeJsonBody(response.body.toString());
        
        // Check if decoded is a Map and contains the expected fields
        if (decoded is Map<String, dynamic>) {
          // Based on your JSON example, the data is at the root level
          // You might need to check if it's wrapped in a 'data' field or not
          if (decoded.containsKey('data')) {
            setState(() {
              _result = decoded['data'];
            });
          } else {
            // If no 'data' field, assume the entire response is the batch info
            setState(() {
              _result = decoded;
            });
          }
          
          if (_result != null && _result!.isNotEmpty) {
            // Successfully loaded data
          } else {
            _showMessage('No data found for this label');
          }
        } else {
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

        _showMessage(message);
      }
    } catch (e) {
      setState(() {
        _result = null;
        _labelController.text = '';
      });
      _showMessage('Error searching label: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  String _formatValue(dynamic value) {
    if (value == null) return 'N/A';
    return value.toString();
  }

  Future<void> _PrintBatchInfo() async {
    if (_result == null) {
      _showMessage('Search label first');
      return;
    }
    // Add your print logic here
    _showMessage('Printing batch info for ${_result!['labelno']}');
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    
    return Scaffold(
      appBar: AppBar(
        title: const Text('Batch Information'),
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
                          // Label Number
                          Text(
                            'Batch Information',
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: Color.fromARGB(255, 15, 148, 20),
                            ),
                          ),
                          const Divider(height: 20),
                          
                          // Display all available fields
                          _buildInfoRow('Label No:', _formatValue(_result!['labelno'])),
                          const SizedBox(height: 8),
                          
                          _buildInfoRow('Item Code:', _formatValue(_result!['itemcode'])),
                          const SizedBox(height: 8),
                          
                          _buildInfoRow('Description:', _formatValue(_result!['description'])),
                          const SizedBox(height: 8),
                          
                          _buildInfoRow('Location:', '${_formatValue(_result!['loccode'])} (${_formatValue(_result!['locationtype'])})'),
                          const SizedBox(height: 8),
                          
                          _buildInfoRow('Quantity:', '${_formatValue(_result!['quantity'])} ${_formatValue(_result!['quantityuom'])}'),
                          const SizedBox(height: 8),
                          
                          if (_result!.containsKey('inventory_id'))
                            _buildInfoRow('Inventory ID:', _formatValue(_result!['inventory_id'])),
                         
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: _PrintBatchInfo,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color.fromARGB(255, 15, 148, 20),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                      ),
                      child: const Text('Print Batch Info'),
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

  Widget _buildInfoRow(String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 100,
          child: Text(
            label,
            style: const TextStyle(
              fontWeight: FontWeight.bold,
              color: Colors.grey,
            ),
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
      ],
    );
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