import 'dart:convert';

import 'package:app/providers/auth_provider.dart';
import 'package:app/screens/inbound/batch_label/batch_list.dart';
import 'package:app/screens/inbound/receipt/receipt_list.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

class Dashboard extends StatefulWidget {
  const Dashboard({super.key});

  @override
  State<Dashboard> createState() => _DashboardState();
}

class _DashboardState extends State<Dashboard> {
  final FetchApi _fetchApi = FetchApi();
  bool _isLoading = true;
  Map<String, dynamic>? _data;
  int? _loadedWarehouseId;

  Future<void> _load() async {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final warehouseId = authProvider.warehouseId;
    
    // Avoid reloading if already loading the same warehouse (optional optimization)
    // but here we want to allow manual refresh via RefreshIndicator too.
    
    setState(() {
      _isLoading = true;
    });

    try {
      final qs = warehouseId == null
          ? '/dashboard/stats'
          : '/dashboard/stats?warehouseId=$warehouseId';
      final response = await _fetchApi.get(qs);
      final decoded = json.decode(response.body);
      
      if (mounted) {
        setState(() {
          _data = decoded is Map<String, dynamic> ? decoded : null;
          _loadedWarehouseId = warehouseId;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _data = null;
        });
      }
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
    // Initial load happens in didChangeDependencies to ensure context is ready
    // and to handle the first warehouse value.
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final authProvider = Provider.of<AuthProvider>(context);
    // Reload if the warehouse ID has changed since the last load
    if (_loadedWarehouseId != authProvider.warehouseId) {
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final pending =
        (_data?['pending_transactions'] as Map?)?.cast<String, dynamic>() ?? {};

    final totalInventory = _asInt(_data?['total_inventory']);
    final goodStock = _asInt(_data?['good_stock']);
    final nearExpiry = _asInt(_data?['near_expiry']);
    final expired = _asInt(_data?['expired']);
    final restricted = _asInt(_data?['restricted']);
    final damaged = _asInt(_data?['damaged']);
    final bulkStorage = _asInt(_data?['bulk_storage']);
    final casePick = _asInt(_data?['case_pick']);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        children: [
          _SectionHeader(title: 'Pending Transactions'),
          const SizedBox(height: 10),
          _DashboardTile(
            count: _asInt(pending['open_receipts']),
            label: 'OPEN RECEIPTS',
            icon: Icons.local_shipping_outlined,
            iconBg: const Color(0xFF0B2A7A),
            isLoading: _isLoading,
            onTap: _isLoading
                ? null
                : () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const ReceiptList(),
                      ),
                    );
                  },
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: _asInt(pending['for_batch_labeling']),
            label: 'BATCH LABELING',
            icon: Icons.local_offer_outlined,
            iconBg: const Color(0xFF0B2A7A),
            isLoading: _isLoading,
            onTap: _isLoading
                ? null
                : () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const BatchList(),
                      ),
                    );
                  },
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: _asInt(pending['for_put_away']),
            label: 'PUT-AWAY',
            icon: Icons.download_rounded,
            iconBg: const Color(0xFF7A3A00),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: _asInt(pending['open_issuance']),
            label: 'OPEN ISSUANCE',
            icon: Icons.local_shipping_outlined,
            iconBg: const Color(0xFF0B2A7A),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 18),
          _SectionHeader(title: 'Inventory Overview'),
          const SizedBox(height: 10),
          _DashboardTile(
            count: totalInventory,
            label: 'TOTAL INVENTORY',
            icon: Icons.inventory_2_outlined,
            iconBg: const Color(0xFF0B2A7A),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: goodStock,
            label: 'GOOD STOCK',
            icon: Icons.check_circle_outline,
            iconBg: const Color(0xFF1B5E20),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: nearExpiry,
            label: 'NEAR EXPIRY',
            icon: Icons.schedule_outlined,
            iconBg: const Color(0xFF7A5A00),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: expired,
            label: 'EXPIRED',
            icon: Icons.error_outline,
            iconBg: const Color(0xFFB00020),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 18),
          _SectionHeader(title: 'Inventory Summary'),
          const SizedBox(height: 10),
          _DashboardTile(
            count: restricted,
            label: 'RESTRICTED',
            icon: Icons.error_outline,
            iconBg: const Color(0xFFB00020),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: damaged,
            label: 'DAMAGED STOCK',
            icon: Icons.report_outlined,
            iconBg: const Color(0xFFB00020),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: bulkStorage,
            label: 'BULK STORAGE',
            icon: Icons.inventory_2_outlined,
            iconBg: const Color(0xFF0B2A7A),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 12),
          _DashboardTile(
            count: casePick,
            label: 'CASE PICK',
            icon: Icons.inventory_2_outlined,
            iconBg: const Color(0xFF7A3A00),
            isLoading: _isLoading,
          ),
          const SizedBox(height: 24),
          const Center(
            child: Text(
              '© 2026 Safexpress WMS. All rights reserved.',
              style: TextStyle(fontSize: 12, color: Colors.grey),
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  int _asInt(dynamic v) {
    if (v is int) return v;
    if (v is double) return v.toInt();
    if (v is String) return int.tryParse(v) ?? 0;
    return 0;
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;

  const _SectionHeader({required this.title});

  @override
  Widget build(BuildContext context) {
    final lineColor = Theme.of(context).colorScheme.primary.withOpacity(0.65);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: const TextStyle(
            fontSize: 22,
            fontWeight: FontWeight.w700,
          ),
        ),
        const SizedBox(height: 10),
        Container(
          height: 2,
          width: 220,
          color: lineColor,
        ),
      ],
    );
  }
}

class _DashboardTile extends StatelessWidget {
  final int count;
  final String label;
  final IconData icon;
  final Color iconBg;
  final VoidCallback? onTap;
  final bool isLoading;

  const _DashboardTile({
    required this.count,
    required this.label,
    required this.icon,
    required this.iconBg,
    required this.isLoading,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final bg = Theme.of(context).cardColor;
    final border = colorScheme.outline.withOpacity(0.25);
    final textColor = colorScheme.onSurface;
    final countText = isLoading ? '—' : count.toString();

    return Material(
      color: bg,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          height: 108,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: border),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      countText,
                      style: TextStyle(
                        fontSize: 34,
                        fontWeight: FontWeight.w700,
                        color: textColor,
                      ),
                    ),
                    const Spacer(),
                    Text(
                      label,
                      style: TextStyle(
                        fontSize: 12,
                        letterSpacing: 1.2,
                        color: textColor.withOpacity(0.7),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Container(
                width: 54,
                height: 54,
                decoration: BoxDecoration(
                  color: iconBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: Colors.white),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
