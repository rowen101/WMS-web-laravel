import 'package:app/models/receipt_model.dart';
import 'package:app/providers/received_shipment.dart';
import 'package:app/screens/inbound/receipt/edit_form.dart';
import 'package:app/screens/inbound/receipt/receipt_form.dart';
import 'package:app/screens/settings/app_settings_screen.dart';
import 'package:flutter/material.dart';
import 'package:skeletonizer/skeletonizer.dart';

class ReceiptList extends StatefulWidget {
  const ReceiptList({super.key});

  @override
  State<ReceiptList> createState() => _ReceiptListState();
}

class _ReceiptListState extends State<ReceiptList> {
  Received receiptHandler = Received();
  late List<ReceivedShipment> data = [];
  bool _isLoading = true;
  String _searchReceiptNo = '';

  void getData() async {
    setState(() {
      _isLoading = true;
    });
    try {
      data =
          await receiptHandler.fetchReceivedShipment(search: _searchReceiptNo);
    } catch (e) {
      // Handle error
      print(e);
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  void initState() {
    super.initState();
    getData();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Receipt List'),
        actions: [
          IconButton(
            icon: const Icon(Icons.search_outlined),
            onPressed: () async {
              final controller = TextEditingController(text: _searchReceiptNo);
              final value = await showDialog<String>(
                context: context,
                builder: (ctx) {
                  return AlertDialog(
                    title: const Text('Search Receipt No'),
                    content: TextField(
                      controller: controller,
                      decoration: const InputDecoration(
                        hintText: 'Enter receipt no',
                      ),
                      autofocus: true,
                      textInputAction: TextInputAction.search,
                      onSubmitted: (v) => Navigator.pop(ctx, v),
                    ),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.pop(ctx),
                        child: const Text('Cancel'),
                      ),
                      TextButton(
                        onPressed: () => Navigator.pop(ctx, controller.text),
                        child: const Text('Search'),
                      ),
                    ],
                  );
                },
              );

              if (!mounted) return;
              if (value != null) {
                setState(() {
                  _searchReceiptNo = value.trim();
                });
                getData();
              }
            },
          ),
        ],
      ),
      floatingActionButton: Column(
        mainAxisAlignment: MainAxisAlignment.end,
        children: [
          const SizedBox(height: 10),
          FloatingActionButton(
            backgroundColor: Colors.teal,
            foregroundColor: Colors.white,
            child: const Icon(Icons.add),
            onPressed: () async {
              final result = await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ReceiptForm()),
              );
              if (result == true ||
                  (result is Map && result['saved'] == true)) {
                getData();
                if (mounted) {
                  final receiptNo = result is Map ? result['receiptno'] : null;
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      behavior: SnackBarBehavior.floating,
                      content: Text(
                        receiptNo == null
                            ? 'Receipt saved successfully'
                            : 'Receipt saved: $receiptNo',
                      ),
                    ),
                  );
                }
              }
            },
          ),
        ],
      ),
      body: Skeletonizer(
        enabled: _isLoading,
        containersColor: Colors.grey[200],
        // Customize the skeleton appearance
        effect: ShimmerEffect(
          baseColor: Colors.grey[300]!,
          highlightColor: Colors.grey[100]!,
        ),
        child: RefreshIndicator(
          onRefresh: () async {
            getData();
          },
          child: !_isLoading && data.isEmpty
              ? ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: const [
                    SizedBox(height: 120),
                    Center(child: Text('No available Receipt')),
                  ],
                )
              : ListView.builder(
                  padding: const EdgeInsets.all(8),
                  itemCount: _isLoading ? 6 : data.length,
                  itemBuilder: (BuildContext context, int index) {
                    if (_isLoading) {
                      return Container(
                        margin: const EdgeInsets.symmetric(vertical: 8),
                        child: const ListTile(
                          leading: CircleAvatar(radius: 20),
                          title: Text('Loading receipt number',
                              style: TextStyle(height: 1.5)),
                          subtitle: Text('Loading document number',
                              style: TextStyle(height: 1.5)),
                        ),
                      );
                    } else {
                      return Dismissible(
                        key: ValueKey(data[index].id),
                        background: Container(
                          color: Colors.green,
                          alignment: Alignment.centerRight,
                          padding: const EdgeInsets.symmetric(horizontal: 20),
                          child: const Icon(Icons.save,
                              color: Colors.white, size: 32),
                        ),
                        secondaryBackground: Container(
                          color: Colors.red,
                          alignment: Alignment.centerLeft,
                          padding: const EdgeInsets.symmetric(horizontal: 20),
                          child: const Icon(Icons.delete,
                              color: Colors.white, size: 32),
                        ),
                        confirmDismiss: (direction) async {
                          if (direction == DismissDirection.endToStart) {
                            return await showDialog(
                              context: context,
                              builder: (ctx) => AlertDialog(
                                title: const Text('Delete?'),
                                content: const Text(
                                    'Do you want to delete this item?'),
                                actions: [
                                  TextButton(
                                    onPressed: () =>
                                        Navigator.of(ctx).pop(false),
                                    child: const Text('Cancel'),
                                  ),
                                  TextButton(
                                    onPressed: () =>
                                        Navigator.of(ctx).pop(true),
                                    child: const Text('Yes'),
                                  ),
                                ],
                              ),
                            );
                          } else if (direction == DismissDirection.startToEnd) {
                            return await showDialog(
                              context: context,
                              builder: (ctx) => AlertDialog(
                                title: const Text('Complete?'),
                                content: const Text(
                                    'Do you want to mark this item as complete?'),
                                actions: [
                                  TextButton(
                                    onPressed: () =>
                                        Navigator.of(ctx).pop(false),
                                    child: const Text('Cancel'),
                                  ),
                                  TextButton(
                                    onPressed: () =>
                                        Navigator.of(ctx).pop(true),
                                    child: const Text('Yes'),
                                  ),
                                ],
                              ),
                            );
                          }
                          return false;
                        },
                        onDismissed: (direction) async {
                          final receiptId = data[index].id;
                          if (direction == DismissDirection.startToEnd) {
                            // Swipe right -> Complete (status C)
                            try {
                              await receiptHandler
                                  .confirmReceivedShipment(receiptId);
                              if (mounted) {
                                setState(() {
                                  data.removeWhere((e) => e.id == receiptId);
                                });
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                      content: Text(
                                          'Receipt completed successfully')),
                                );
                              }
                            } catch (e) {
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                      content:
                                          Text('Error completing receipt: $e')),
                                );
                                getData();
                              }
                            }
                          } else if (direction == DismissDirection.endToStart) {
                            // Swipe left -> Delete/Cancel (status X)
                            try {
                              await receiptHandler
                                  .deleteReceivedShipment(receiptId);
                              if (mounted) {
                                setState(() {
                                  data.removeWhere((e) => e.id == receiptId);
                                });
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(
                                      content:
                                          Text('Receipt deleted successfully')),
                                );
                              }
                            } catch (e) {
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                      content:
                                          Text('Error deleting receipt: $e')),
                                );
                                getData();
                              }
                            }
                          }
                        },
                        child: Card(
                          margin: const EdgeInsets.symmetric(
                              vertical: 4, horizontal: 8),
                          elevation: 2,
                          child: ListTile(
                            onTap: () async {
                              final result = await Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) =>
                                      EditForm(receipt: data[index]),
                                ),
                              );
                              if (result == true) {
                                getData();
                              }
                            },
                            leading: CircleAvatar(
                              backgroundColor: Colors.teal[100],
                              child: Text("${data[index].id}",
                                  style: const TextStyle(color: Colors.teal)),
                            ),
                            title: Text(
                              data[index].receiptno,
                              style:
                                  const TextStyle(fontWeight: FontWeight.bold),
                            ),
                            subtitle: Text(
                                'Supplier: ${data[index].supname ?? 'N/A'}'
                                '\nDocument No: ${data[index].documentno ?? 'N/A'}'),
                            trailing: const Icon(Icons.chevron_right),
                          ),
                        ),
                      );
                    }
                  },
                ),
        ),
      ),
    );
  }
}
