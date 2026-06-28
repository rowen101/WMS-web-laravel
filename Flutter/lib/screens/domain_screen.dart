import 'package:app/db/database_helper.dart';
import 'package:app/screens/username_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:shared_preferences/shared_preferences.dart';

class DomainScreen extends StatefulWidget {
  static const String routeName = '/domain';
  const DomainScreen({super.key});

  @override
  State<DomainScreen> createState() => _DomainScreenState();
}

class _DomainScreenState extends State<DomainScreen> {
  bool _isLoading = false;
  bool _dbInitialized = false;
  final TextEditingController _domainController = TextEditingController();
  final DatabaseHelper _dbHelper = DatabaseHelper.instance;
  List<String> _savedDomains = [];

  @override
  void initState() {
    super.initState();
    _initializeDatabase();
  }

  Future<void> _initializeDatabase() async {
    setState(() => _isLoading = true);
    try {
      if (kIsWeb) {
        setState(() => _dbInitialized = true);
        await _loadSavedDomains();
      } else {
        await DatabaseHelper.instance.database;
        setState(() => _dbInitialized = true);
        await _loadSavedDomains();
      }
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _loadSavedDomains() async {
    setState(() => _isLoading = true);
    if (kIsWeb) {
      final prefs = await SharedPreferences.getInstance();
      _savedDomains = prefs.getStringList('domain_list') ?? [];
    } else {
      _savedDomains = await _dbHelper.getDomains();
    }
    setState(() => _isLoading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Domain Login')),
      body: _buildDomainForm(),
    );
  }

  Widget _buildDomainForm() {
    final isDarkMode = Theme.of(context).brightness == Brightness.dark;
    return Padding(
      padding: const EdgeInsets.all(16.0),
      child: Form(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            if (_savedDomains.isNotEmpty) ...[
              const Text('Saved Domains:',
                  style: TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 10),
              SizedBox(
                height: 100,
                child: ListView.builder(
                  itemCount: _savedDomains.length,
                  itemBuilder: (context, index) => Card(
                    child: ListTile(
                      title: Text(_savedDomains[index]),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete),
                        onPressed: () => _deleteDomain(_savedDomains[index]),
                      ),
                      onTap: () {
                        _domainController.text = _savedDomains[index];
                        _submit();
                      },
                    ),
                  ),
                ),
              ),
              const Divider(),
            ],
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
                      controller: _domainController,
                      decoration: const InputDecoration(
                        hintText: 'Enter / Scan domain.',
                        border: InputBorder.none,
                      ),
                      textInputAction: TextInputAction.go,
                      onSubmitted: (_) => _submit(),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: isDarkMode ? Colors.black26 : Colors.white,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.qr_code_scanner),
                      iconSize: 24,
                      color: Theme.of(context).colorScheme.primary,
                      tooltip: 'Scan QR',
                      onPressed: _scanQrCode,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            Row(
              children: [
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _isLoading ? null : _submit,
                    label: const Text('Next'),
                    icon: const Icon(Icons.arrow_forward),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _scanQrCode() async {
    final result = await Navigator.push<String>(
      context,
      MaterialPageRoute(
        builder: (context) => const DomainQrScannerScreen(),
      ),
    );
    if (!mounted || result == null || result.trim().isEmpty) return;

    final raw = result.trim().replaceAll(RegExp(r'\s+'), '');
    String? scheme;
    try {
      if (raw.contains('://')) {
        final uri = Uri.parse(raw);
        if (uri.scheme.isNotEmpty) {
          scheme = uri.scheme;
        }
      }
    } catch (_) {}

    final parsed = _parseAddressInput(raw);
    final schemeToUse = scheme ?? 'http';
    setState(() {
      _domainController.text = parsed.port != null
          ? '$schemeToUse://${parsed.address}:${parsed.port}'
          : '$schemeToUse://${parsed.address}';
    });
  }

  ({String address, int? port}) _parseAddressInput(String input) {
    final raw = input.trim().replaceAll(RegExp(r'\s+'), '');
    if (raw.isEmpty) return (address: '', port: null);

    try {
      final withScheme = raw.contains('://') ? raw : 'http://$raw';
      final uri = Uri.parse(withScheme);
      if (uri.host.isNotEmpty) {
        final port = uri.hasPort ? uri.port : null;
        return (address: uri.host, port: port);
      }
    } catch (_) {}

    final idx = raw.lastIndexOf(':');
    if (idx > 0 && idx < raw.length - 1) {
      final host = raw.substring(0, idx).trim();
      final port = int.tryParse(raw.substring(idx + 1).trim());
      if (host.isNotEmpty && port != null) {
        return (address: host, port: port);
      }
    }

    return (address: raw, port: null);
  }

  String? _normalizeBaseUrl(String input) {
    final raw = input.trim().replaceAll(RegExp(r'\s+'), '');
    if (raw.isEmpty) return null;

    final withScheme = raw.contains('://') ? raw : 'http://$raw';
    try {
      final uri = Uri.parse(withScheme);
      if (uri.host.isEmpty) return null;
      final scheme = uri.scheme.isNotEmpty ? uri.scheme : 'http';
      var port = uri.hasPort ? ':${uri.port}' : '';
      if (!uri.hasPort) {
        final m = RegExp(r'^https?:\/\/[^\/:]+:(\d+)$').firstMatch(withScheme);
        if (m != null) {
          port = ':${m.group(1)}';
        }
      }
      return '$scheme://${uri.host}$port';
    } catch (_) {
      return null;
    }
  }

  Future<void> _submit() async {
    if (_domainController.text.isEmpty) return;
    final prefs = await SharedPreferences.getInstance();
    final baseUrl = _normalizeBaseUrl(_domainController.text);
    if (baseUrl == null) return;

    await prefs.setString('address', baseUrl);
    await prefs.setString('serverAddress', baseUrl);
    await prefs.remove('serverPort');
    setState(() => _isLoading = true);

    // Save the domain to SQLite
    if (kIsWeb) {
      final list = prefs.getStringList('domain_list') ?? [];
      if (!list.contains(baseUrl)) {
        list.add(baseUrl);
        await prefs.setStringList('domain_list', list);
      }
    } else {
      await _dbHelper.insertDomain(baseUrl);
    }

    setState(() => _isLoading = false);

    // Navigate to UsernameScreen with the domain
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => UsernameScreen(domain: baseUrl),
      ),
    );
  }

  Future<void> _deleteDomain(String domain) async {
    await _dbHelper.deleteDomain(domain);
    await _loadSavedDomains();
  }

  @override
  void dispose() {
    _domainController.dispose();
    super.dispose();
  }
}

class DomainQrScannerScreen extends StatefulWidget {
  const DomainQrScannerScreen({super.key});

  @override
  State<DomainQrScannerScreen> createState() => _DomainQrScannerScreenState();
}

class _DomainQrScannerScreenState extends State<DomainQrScannerScreen> {
  final MobileScannerController _controller = MobileScannerController();
  bool _handled = false;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _handleBarcode(BarcodeCapture barcodes) async {
    if (_handled) return;
    if (!mounted) return;
    final barcode = barcodes.barcodes.firstOrNull;
    final value = barcode?.displayValue?.trim();
    if (value == null || value.isEmpty) return;
    _handled = true;
    try {
      await _controller.stop();
    } catch (_) {}
    if (mounted) {
      Navigator.pop(context, value);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Scan QR Code')),
      backgroundColor: Colors.black,
      body: Stack(
        children: [
          MobileScanner(controller: _controller, onDetect: _handleBarcode),
          Align(
            alignment: Alignment.bottomCenter,
            child: Container(
              alignment: Alignment.center,
              height: 100,
              color: const Color.fromRGBO(0, 0, 0, 0.4),
              child: const Text(
                'Point camera at a QR code',
                style: TextStyle(color: Colors.white),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
