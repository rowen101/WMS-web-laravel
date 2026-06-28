import 'package:app/models/movement_model.dart';
import 'package:app/providers/movement_provider.dart';
import 'package:app/screens/inbound/batch_label/batch_info.dart';
import 'package:app/screens/stock_management/destination.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

class StageListScreen extends StatefulWidget {
  final String title;
  final String type; // 'PA' or 'ST' or 'SI' or 'STL' or 'STB'

  const StageListScreen({super.key, required this.title, required this.type});

  @override
  State<StageListScreen> createState() => _StageListScreenState();
}

class _StageListScreenState extends State<StageListScreen> {
  final TextEditingController _searchController = TextEditingController();
  bool _isLoading = false;
  bool _hasSearched = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      // Only auto-fetch data for PA (Putaway) on screen load
      if (widget.type == 'PA') {
        _hasSearched = true;
        _fetchData();
      }
    });
  }

  void _showMessage(String message) {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final messenger = ScaffoldMessenger.maybeOf(context);
      messenger?.showSnackBar(SnackBar(
        content: Text(message),
        backgroundColor: Colors.redAccent,
        duration: const Duration(seconds: 4),
      ));
    });
  }

  Future<void> _fetchData() async {
    setState(() => _isLoading = true);
    try {
      final provider = Provider.of<MovementProvider>(context, listen: false);
      if (widget.type == 'PA') {
        await provider.fetchPutawayItems();
      } else if (widget.type == 'ST') {
        await provider.fetchStockTransferItems();
      } else if (widget.type == 'SI') {
        await provider.fetchStockIssuanceItems();
      } else if (widget.type == 'STL') {
        await provider.fetchStockTransferByLocationItems();
      } else if (widget.type == 'STB') {
        await provider.fetchStockTransferByBatchItems();
      }
    } catch (e) {
      _showMessage('Errors fetching datas: $e');
    } finally {
      if (mounted)
        setState(() {
          _isLoading = false;
          _hasSearched = true;
        });
    }
  }

  Future<void> _scanBarcode() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const SimpleScannerScreen(),
      ),
    );

    if (result != null && mounted) {
      _searchController.text = result;
      // Fetch data for ST and SI types after scanning
      if (widget.type != 'PA') {
        await _fetchData();
      } else {
        // For PA, just update the filter
        setState(() => _hasSearched = true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final movementProvider = Provider.of<MovementProvider>(context);
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;

    // Client-side filtering based on _searchController.text
    final filteredItems = movementProvider.items.where((item) {
      final query = _searchController.text.toLowerCase();
      return item.labelNo.toLowerCase().contains(query) ||
          item.itemCode.toLowerCase().contains(query) ||
          item.description.toLowerCase().contains(query);
    }).toList();

    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title),
        backgroundColor: const Color.fromARGB(255, 15, 148, 20),
        foregroundColor: Colors.white,
      ),
      body: Column(
        children: [
          // Scan/Search Bar
          Padding(
            padding: const EdgeInsets.all(16.0),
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
                      controller: _searchController,
                      onSubmitted: (val) async {
                        // Fetch data for ST and SI types when user submits search
                        if (widget.type != 'PA') {
                          if (val.isNotEmpty) {
                            await _fetchData();
                          }
                        }
                      },
                      decoration: const InputDecoration(
                        hintText: 'Enter / Scan Label no.',
                        border: InputBorder.none,
                      ),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.qr_code_scanner),
                    onPressed: _scanBarcode,
                  ),
                ],
              ),
            ),
          ),
          // List
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _fetchData,
                    child: !_hasSearched && widget.type != 'PA'
                        ? Center(
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(Icons.search,
                                    size: 48, color: Colors.grey),
                                const SizedBox(height: 16),
                                Text(
                                  'Scan QR code or enter label number and press Enter',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(color: Colors.grey[600]),
                                ),
                              ],
                            ),
                          )
                        : filteredItems.isEmpty
                            ? const Center(child: Text('No items found'))
                            : ListView.builder(
                                itemCount: filteredItems.length,
                                itemBuilder: (context, index) {
                                  final item = filteredItems[index];
                                  return Card(
                                    margin: const EdgeInsets.symmetric(
                                        horizontal: 16, vertical: 8),
                                    child: ListTile(
                                      title: Text(item.labelNo,
                                          style: const TextStyle(
                                              fontWeight: FontWeight.bold)),
                                      subtitle: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                              '${item.itemCode} - ${item.description}'),
                                          Text(
                                              'Qty: ${_formatQty(item.quantity)} ${item.quantityUom}'),
                                          if (item.lotNum != null)
                                            Text('Lot: ${item.lotNum}'),
                                          Text(
                                              'Loc: ${item.locCode ?? item.locationId}'),
                                          Text(
                                              'Type: ${item.locationType ?? ''}'),
                                        ],
                                      ),
                                      trailing: const Icon(Icons.chevron_right),
                                      onTap: () async {
                                        final saved =
                                            await Navigator.push<bool>(
                                          context,
                                          MaterialPageRoute(
                                            builder: (context) =>
                                                DestinationScreen(
                                              item: item,
                                              type: widget.type,
                                            ),
                                          ),
                                        );
                                        if (saved == true && mounted) {
                                          _fetchData();
                                        }
                                      },
                                    ),
                                  );
                                },
                              ),
                  ),
          ),
        ],
      ),
    );
  }

  String _formatQty(double qty) {
    if (qty % 1 == 0) return qty.toInt().toString();
    return qty.toString();
  }
}
