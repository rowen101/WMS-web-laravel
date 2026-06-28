import 'dart:convert';

import 'package:app/providers/auth_provider.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

class WarehouseSelectScreen extends StatefulWidget {
  const WarehouseSelectScreen({super.key});

  @override
  State<WarehouseSelectScreen> createState() => _WarehouseSelectScreenState();
}

class _WarehouseSelectScreenState extends State<WarehouseSelectScreen> {
  final FetchApi _fetchApi = FetchApi();
  bool _isLoading = true;
  List<dynamic> _warehouses = [];

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
    });
    try {
      final response = await _fetchApi.get('/user/warehouses');
      final decoded = json.decode(response.body);
      setState(() {
        _warehouses = decoded is List ? decoded : [];
      });
    } catch (_) {
      setState(() {
        _warehouses = [];
      });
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
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final authProvider = Provider.of<AuthProvider>(context);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Change Warehouse'),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _warehouses.isEmpty
              ? const Center(child: Text('No available Warehouse'))
              : ListView.separated(
                  itemCount: _warehouses.length,
                  separatorBuilder: (_, __) => const Divider(height: 1),
                  itemBuilder: (context, index) {
                    final w = _warehouses[index] as Map<String, dynamic>;
                    final id = w['id'] as int?;
                    final code = w['code']?.toString() ?? '';
                    final description = w['description']?.toString() ?? '';
                    final isSelected = id != null && id == authProvider.warehouseId;

                    return ListTile(
                      title: Text(code.isNotEmpty ? code : description),
                      subtitle: code.isNotEmpty && description.isNotEmpty
                          ? Text(description)
                          : null,
                      trailing: isSelected ? const Icon(Icons.check) : null,
                      onTap: id == null
                          ? null
                          : () async {
                              await Provider.of<AuthProvider>(context,
                                      listen: false)
                                  .setWarehouse(
                                id,
                                code.isNotEmpty ? code : description,
                              );
                              if (context.mounted) {
                                Navigator.pop(context);
                              }
                            },
                    );
                  },
                ),
    );
  }
}

