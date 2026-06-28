import 'dart:convert';
import 'package:app/models/receipt_model.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:intl/intl.dart';

class BatchInfoScreen extends StatefulWidget {
  final ReceivedShipment receipt;

  const BatchInfoScreen({super.key, required this.receipt});

  @override
  State<BatchInfoScreen> createState() => _BatchInfoScreenState();
}

class _BatchInfoScreenState extends State<BatchInfoScreen> {
  final _formKey = GlobalKey<FormState>();
  final FetchApi _fetchApi = FetchApi();

  // Controllers
  final TextEditingController _searchController = TextEditingController();
  final TextEditingController _qtyController = TextEditingController();
  final TextEditingController _lotNoController = TextEditingController();
  final TextEditingController _remarksController = TextEditingController();

  // State variables
  bool _isLoading = false;
  bool _autoPrint = false;
  Map<String, dynamic>? _selectedItem;
  DateTime? _mfgDate;
  DateTime? _expiryDate;
  String _uom = '';

  // Search results
  List<dynamic> _searchResults = [];

  Future<void> _scanBarcode() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (!mounted) return;

    if (result != null) {
      _searchController.text = result;
      _searchItem(result);
    }
  }

  Future<void> _searchItem(String query) async {
    if (query.isEmpty) return;

    setState(() => _isLoading = true);
    try {
      // Assuming FetchApi has a get method that handles base URL
      final response = await _fetchApi.get('/batch/search-item?query=$query');

      if (response.statusCode == 200) {
        final List<dynamic> results = json.decode(response.body);
        if (results.length == 1) {
          _selectItem(results[0]);
        } else if (results.isNotEmpty) {
          setState(() {
            _searchResults = results;
          });
          _showSelectionDialog();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('No item found')),
          );
        }
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error searching item: $e')),
      );
    } finally {
      setState(() => _isLoading = false);
    }
  }

  void _showSelectionDialog() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Select Item'),
        content: SizedBox(
          width: double.maxFinite,
          child: ListView.builder(
            shrinkWrap: true,
            itemCount: _searchResults.length,
            itemBuilder: (context, index) {
              final item = _searchResults[index];
              return ListTile(
                title: Text(item['itemcode']),
                subtitle: Text(item['description']),
                onTap: () {
                  Navigator.pop(context);
                  _selectItem(item);
                },
              );
            },
          ),
        ),
      ),
    );
  }

  void _selectItem(Map<String, dynamic> item) {
    setState(() {
      _selectedItem = item;
      _uom = item['handlingunit'] ?? 'PIECE'; // Default or from item
      _searchResults.clear();
      _searchController.text = item['itemcode'];
    });
  }

  Future<void> _getLotDates(String lotNo) async {
    if (_selectedItem == null || lotNo.isEmpty) {
      // Clear dates if input is empty
      setState(() {
        _mfgDate = null;
        _expiryDate = null;
      });
      return;
    }

    setState(() => _isLoading = true);
    try {
      final payload = json.encode({
        'lotno': lotNo,
        'itemcode': _selectedItem!['itemcode'],
      });

      // Use endpoint without leading slash if FetchApi handles it, or keep it if not.
      // Based on typical patterns, if base has /api, we just need batch/...
      // But let's rely on the FetchApi fix I just applied to handle slashes.
      final response = await _fetchApi.post('/batch/get-item-dates', payload);

      if (response.statusCode == 200) {
        // Robust JSON parsing: find the first '{' and last '}'
        String body = response.body.toString();
        int startIndex = body.indexOf('{');
        int endIndex = body.lastIndexOf('}');

        if (startIndex != -1 && endIndex != -1) {
          String jsonString = body.substring(startIndex, endIndex + 1);
          try {
            final data = json.decode(jsonString);
            setState(() {
              if (data['ManufacturingDate'] != null) {
                _mfgDate = DateTime.tryParse(data['ManufacturingDate']);
              }
              if (data['ExpiryDate'] != null) {
                _expiryDate = DateTime.tryParse(data['ExpiryDate']);
              }
            });
          } catch (e) {
            throw Exception("JSON Parse Error: $e\nBody: $body");
          }
        } else {
          // Not JSON
          throw Exception("Invalid response format (No JSON found): $body");
        }
      } else {
        // Try to decode error, if fails, use raw body
        String errorMessage;
        try {
          final error = json.decode(response.body);
          errorMessage = error['message'] ?? 'Failed to get dates';
        } catch (_) {
          errorMessage = 'Error ${response.statusCode}: ${response.body}';
        }

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(errorMessage)),
        );
      }
    } catch (e) {
      print(e);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error: $e')),
      );
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _confirm() async {
    if (_selectedItem == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select an item')),
      );
      return;
    }
    if (_qtyController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter quantity')),
      );
      return;
    }

    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Confirm'),
        content: const Text('Do you want to confirm this batch?'),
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

    setState(() => _isLoading = true);
    try {
      final payload = json.encode({
        'receiptheader_id': widget.receipt.id,
        'podetail_id': 0,
        'itemmaster_id': _selectedItem!['id'],
        'description': _selectedItem!['description'],
        'qtyreceived': double.tryParse(_qtyController.text) ?? 0,
        'qtyuom': _uom,
        'qtyconfirmed': double.tryParse(_qtyController.text) ?? 0,
        'lotno': _lotNoController.text,
        'mfgdate': _mfgDate?.toIso8601String(),
        'expirydate': _expiryDate?.toIso8601String(),
        'autoprint': _autoPrint,
        'remarks': _remarksController.text,
      });

      final response = await _fetchApi.post('/batch/store', payload);

      final sc = response.statusCode;
      if (sc >= 200 && sc < 300) {
        String? labelNo;
        final body = response.body.toString();
        if (body.isNotEmpty) {
          try {
            int s = body.indexOf('{');
            int e = body.lastIndexOf('}');
            final jsonStr =
                (s != -1 && e != -1) ? body.substring(s, e + 1) : body;
            final data = json.decode(jsonStr);
            labelNo = data['labelno']?.toString();
          } catch (_) {}
        }

        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(labelNo != null && labelNo.isNotEmpty
                  ? 'Batch saved successfully. Label No: $labelNo'
                  : 'Batch saved successfully'),
              backgroundColor: Colors.green,
            ),
          );
          Navigator.pop(context);
        }
      } else {
        String message = 'Failed to save batch';
        try {
          final err = json.decode(response.body);
          message = err['message']?.toString() ?? message;
        } catch (_) {}
        throw Exception(message);
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error saving batch: $e')),
      );
    } finally {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    final cardColor = isDarkMode ? Colors.grey[850] : const Color(0xFFF0F4F8);
    final labelColor = isDarkMode ? Colors.grey[400] : Colors.grey;

    return Scaffold(
      appBar: AppBar(
        title: const Text('New Batch Label'),
        backgroundColor: const Color.fromARGB(255, 15, 148, 20),
        foregroundColor: Colors.white,
        elevation: 0,
        actions: [
          Row(
            children: [
              const Text('Auto Print', style: TextStyle(color: Colors.white)),
              Checkbox(
                value: _autoPrint,
                onChanged: (bool? val) {
                  setState(() {
                    _autoPrint = val ?? false;
                  });
                },
                checkColor: const Color.fromARGB(255, 15, 148, 20),
                fillColor: MaterialStateProperty.resolveWith((states) {
                  if (states.contains(MaterialState.selected)) {
                    return Colors.white;
                  }
                  return Colors.white;
                }),
              ),
            ],
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Search Input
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
                      controller: _searchController,
                      decoration: const InputDecoration(
                        hintText: 'Enter / Scan Item no.',
                        border: InputBorder.none,
                      ),
                      onSubmitted: _searchItem,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.qr_code_scanner),
                    onPressed: _scanBarcode,
                  ),
                ],
              ),
            ),

            if (_selectedItem != null) ...[
              const SizedBox(height: 20),
              // Item Info Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: cardColor,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Item Code', style: TextStyle(color: labelColor)),
                    Text(_selectedItem!['itemcode'],
                        style: const TextStyle(
                            fontSize: 16, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 10),
                    Text('Description', style: TextStyle(color: labelColor)),
                    Text(_selectedItem!['description'],
                        style: const TextStyle(fontSize: 16)),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Per Batch',
                                  style: TextStyle(color: labelColor)),
                              Text('${_selectedItem!['unitqtyperbatch'] ?? 0}',
                                  style: const TextStyle(fontSize: 16)),
                            ],
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('SL', style: TextStyle(color: labelColor)),
                              Text('${_selectedItem!['shelflife'] ?? 0}',
                                  style: const TextStyle(fontSize: 16)),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Quantity',
                                  style: TextStyle(color: labelColor)),
                              TextField(
                                controller: _qtyController,
                                keyboardType: TextInputType.number,
                                decoration: const InputDecoration(
                                  isDense: true,
                                  contentPadding:
                                      EdgeInsets.symmetric(vertical: 8),
                                ),
                              ),
                            ],
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('UOM', style: TextStyle(color: labelColor)),
                              Text(_uom, style: const TextStyle(fontSize: 16)),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 20),
              // Lot No
              const Text('Lot No (MMDDYYYY)'),
              const SizedBox(height: 8),
              TextField(
                controller: _lotNoController,
                decoration: InputDecoration(
                  filled: true,
                  fillColor: isDarkMode ? Colors.grey[800] : Colors.grey[100],
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: BorderSide.none,
                  ),
                ),
                textInputAction: TextInputAction.go,
                onSubmitted: _getLotDates,
              ),

              const SizedBox(height: 16),
              // MFG Date
              const Text('MFG Date'),
              const SizedBox(height: 8),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                decoration: BoxDecoration(
                  color: isDarkMode ? Colors.grey[800] : Colors.grey[100],
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(_mfgDate != null
                        ? DateFormat('yyyy-MM-dd').format(_mfgDate!)
                        : ''),
                    const Icon(Icons.calendar_today, color: Colors.blue),
                  ],
                ),
              ),

              const SizedBox(height: 16),
              // Expiry Date
              const Text('Expiry Date'),
              const SizedBox(height: 8),
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                decoration: BoxDecoration(
                  color: isDarkMode ? Colors.grey[800] : Colors.grey[100],
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(_expiryDate != null
                        ? DateFormat('yyyy-MM-dd').format(_expiryDate!)
                        : ''),
                    const Icon(Icons.calendar_today, color: Colors.blue),
                  ],
                ),
              ),

              const SizedBox(height: 16),
              // Remarks
              const Text('Remarks'),
              const SizedBox(height: 8),
              TextField(
                controller: _remarksController,
                decoration: InputDecoration(
                  filled: true,
                  fillColor: isDarkMode ? Colors.grey[800] : Colors.grey[100],
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(8),
                    borderSide: BorderSide.none,
                  ),
                ),
              ),

              const SizedBox(height: 30),
              // Buttons
              Row(
                children: [
                  Expanded(
                    child: TextButton(
                      onPressed: () => Navigator.pop(context),
                      child: const Text('Back'),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: _confirm,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.blue,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(8),
                        ),
                      ),
                      child: const Text('Confirm'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class SimpleScannerScreen extends StatefulWidget {
  const SimpleScannerScreen({super.key});

  @override
  State<SimpleScannerScreen> createState() => _SimpleScannerScreenState();
}

class _SimpleScannerScreenState extends State<SimpleScannerScreen> {
  // MobileScannerController controller = MobileScannerController();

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
