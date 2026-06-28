import 'package:app/screens/stock_management/stage_list.dart';
import 'package:flutter/material.dart';

class MovementScreen extends StatelessWidget {
  const MovementScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Movement Confirmation'),
        backgroundColor: const Color.fromARGB(255, 15, 148, 20),
        foregroundColor: Colors.white,
      ),
      body: ListView(
        children: [
          _buildMenuItem(
            context,
            icon: Icons.warehouse,
            title: 'Putaway',
            onTap: () {
              Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) => const StageListScreen(
                          title: 'Putaway Confirmation', type: 'PA')));
            },
          ),
          _buildMenuItem(
            context,
            icon: Icons.sync_alt,
            title: 'Stock Transfer',
            onTap: () {
              Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) => const StageListScreen(
                          title: 'Stock Transfer Confirmation', type: 'ST')));
            },
          ),
          _buildMenuItem(
            context,
            icon: Icons.inventory,
            title: 'Stock Replenishment',
            onTap: () {
              // TODO: Navigate to Stock Replenishment screen
            },
          ),
          _buildMenuItem(
            context,
            icon: Icons.outbox,
            title: 'Stock Issuance',
            onTap: () {
              Navigator.push(
                  context,
                  MaterialPageRoute(
                      builder: (context) => const StageListScreen(
                          title: 'Stock Issuance Confirmation', type: 'SI')));
            },
          ),
        ],
      ),
    );
  }

  Widget _buildMenuItem(BuildContext context, {required IconData icon, required String title, required VoidCallback onTap}) {
    return ListTile(
      leading: Icon(icon, size: 30),
      title: Text(title, style: const TextStyle(fontSize: 18)),
      onTap: onTap,
      trailing: const Icon(Icons.chevron_right),
    );
  }
}
