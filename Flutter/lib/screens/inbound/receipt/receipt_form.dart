import 'dart:convert';
import 'package:app/models/receipt_model.dart';
import 'package:app/providers/received_shipment.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:intl/intl.dart';

class ReceiptForm extends StatefulWidget {
  const ReceiptForm({super.key});

  @override
  State<ReceiptForm> createState() => _ReceiptFormState();
}

class _ReceiptFormState extends State<ReceiptForm> {
  final _formKey = GlobalKey<FormBuilderState>();
  final Received receiptHandler = Received();
  final FetchApi _fetchApi = FetchApi();

  // Controllers for each field
  final TextEditingController _receiptnoController = TextEditingController();

  DateTime? _receiptdate;
  final TextEditingController _referencenoController = TextEditingController();
  final TextEditingController _documentnoController = TextEditingController();
  DateTime? _documentdate;
  final TextEditingController _supplierIdController = TextEditingController();
  final TextEditingController _supnameController = TextEditingController();
  final TextEditingController _deliverynoController = TextEditingController();
  final TextEditingController _truckerController = TextEditingController();
  final TextEditingController _platenoController = TextEditingController();
  final TextEditingController _cvnoController = TextEditingController();
  final TextEditingController _driverController = TextEditingController();
  DateTime? _arrivaldate;
  DateTime? _unloadingstart;
  DateTime? _unloadingfinish;
  final TextEditingController _remarksController = TextEditingController();

  // State for dropdowns
  List<dynamic> _suppliers = [];
  bool _isLoadingSuppliers = false;
  int? _selectedSupplierId;
  String? _selectedStatus = 'O';

  @override
  void initState() {
    super.initState();
    _fetchSuppliers();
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

  Future<void> _fetchSuppliers() async {
    setState(() {
      _isLoadingSuppliers = true;
    });
    try {
      final response = await _fetchApi.get('/suppliers');
      if (response.statusCode == 200) {
        setState(() {
          _suppliers = _decodeJsonBody(response.body);
          final selectedId = _selectedSupplierId;
          if (selectedId != null &&
              !_suppliers.any((s) => s['id'] == selectedId)) {
            _selectedSupplierId = null;
            _supnameController.text = '';
          }
        });
      } else {
        // Handle error
        print('Failed to fetch suppliers: ${response.statusCode}');
      }
    } catch (e) {
      print('Error fetching suppliers: $e');
    } finally {
      if (mounted) {
        setState(() {
          _isLoadingSuppliers = false;
        });
      }
    }
  }

  Future<void> _pickDate(BuildContext context, DateTime? initial,
      Function(DateTime) onPicked) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: initial ?? DateTime.now(),
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
    );
    if (picked != null) {
      // If needed, show time picker too for arrival date
      onPicked(picked);
    }
  }

  Future<void> _pickDateTime(BuildContext context, DateTime? initial,
      Function(DateTime) onPicked) async {
    final date = await showDatePicker(
      context: context,
      initialDate: initial ?? DateTime.now(),
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
    );
    if (date != null && context.mounted) {
      final time = await showTimePicker(
        context: context,
        initialTime: TimeOfDay.fromDateTime(initial ?? DateTime.now()),
      );
      if (time != null) {
        onPicked(
            DateTime(date.year, date.month, date.day, time.hour, time.minute));
      }
    }
  }

  Future<void> _saveReceipt() async {
    if (_selectedSupplierId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select a supplier')),
      );
      return;
    }
    if (_formKey.currentState!.saveAndValidate()) {
      try {
        final formData = _formKey.currentState!.value;
        final payload = Map<String, dynamic>.from(formData);

        // Add date fields
        if (_receiptdate != null)
          payload['receiptdate'] = _receiptdate!.toIso8601String();
        if (_documentdate != null)
          payload['documentdate'] = _documentdate!.toIso8601String();
        if (_arrivaldate != null)
          payload['arrivaldate'] = _arrivaldate!.toIso8601String();
        if (_unloadingstart != null)
          payload['unloadingstart'] = _unloadingstart!.toIso8601String();
        if (_unloadingfinish != null)
          payload['unloadingfinish'] = _unloadingfinish!.toIso8601String();

        payload['supplier_id'] = _selectedSupplierId;
        payload['supname'] = _supnameController.text;

        // Status
        payload['status'] = _selectedStatus;

        final created = await receiptHandler.postReceivedShipment(payload);

        if (mounted) {
          Navigator.pop(context, {
            'saved': true,
            'receiptno': created?.receiptno ?? payload['receiptno'],
          });
        }
      } catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Error saving receipt: $e')),
          );
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Receipt Form'),
          backgroundColor: const Color.fromARGB(255, 15, 148, 20),
          foregroundColor: Colors.white,
          actions: [
            IconButton(
              icon: const Icon(Icons.save),
              onPressed: _saveReceipt,
              tooltip: 'Save',
            ),
          ],
          bottom: const TabBar(
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white70,
            indicatorColor: Colors.white,
            tabs: [
              Tab(text: 'Header Information'),
              Tab(text: 'Delivery Details'),
            ],
          ),
        ),
        body: FormBuilder(
          key: _formKey,
          child: TabBarView(
            children: [
              _buildHeaderTab(),
              _buildDeliveryTab(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildHeaderTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Receipt No
          FormBuilderTextField(
            name: 'receiptno',
            controller: _receiptnoController,
            decoration: const InputDecoration(
              labelText: 'Receipt no.',
              hintText: 'Auto Generate',
              border: OutlineInputBorder(),
            ),
            readOnly: true, // Usually auto-generated
          ),
          const SizedBox(height: 16),
          // Receipt Date
          InkWell(
            onTap: () => _pickDate(
                context, _receiptdate, (d) => setState(() => _receiptdate = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Receipt Date',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _receiptdate == null
                    ? 'dd/mm/yyyy'
                    : DateFormat('dd/MM/yyyy').format(_receiptdate!),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Supplier (Dropdown)
          FormBuilderDropdown<int>(
            name: 'supplier_id',
            initialValue: _selectedSupplierId,
            enabled: !_isLoadingSuppliers,
            decoration: const InputDecoration(
              labelText: 'Supplier *',
              border: OutlineInputBorder(),
            ),
            items: _suppliers.map<DropdownMenuItem<int>>((supplier) {
              return DropdownMenuItem<int>(
                value: supplier['id'],
                child: Text('${supplier['supcode']} - ${supplier['supname']}'),
              );
            }).toList(),
            onChanged: (val) {
              setState(() {
                _selectedSupplierId = val;
              });
              if (val != null) {
                final supplier = _suppliers.firstWhere((s) => s['id'] == val);
                _supnameController.text = supplier['supname'];
                _formKey.currentState?.fields['supname']
                    ?.didChange(supplier['supname']);
              } else {
                _supnameController.text = '';
                _formKey.currentState?.fields['supname']?.didChange('');
              }
            },
            validator: FormBuilderValidators.compose([
              FormBuilderValidators.required(),
            ]),
          ),
          // Hidden field for supname binding
          Visibility(
            visible: false,
            child: Column(
              children: [
                FormBuilderTextField(
                    name: 'supname', controller: _supnameController),
              ],
            ),
          ),
          const SizedBox(height: 16),

          // Reference Number
          FormBuilderTextField(
            name: 'referenceno',
            controller: _referencenoController,
            decoration: const InputDecoration(
              labelText: 'Reference Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Document Number
          FormBuilderTextField(
            name: 'documentno',
            controller: _documentnoController,
            decoration: const InputDecoration(
              labelText: 'Document Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Document Date
          InkWell(
            onTap: () => _pickDate(context, _documentdate,
                (d) => setState(() => _documentdate = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Document Date',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _documentdate == null
                    ? 'dd/mm/yyyy'
                    : DateFormat('dd/MM/yyyy').format(_documentdate!),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Status
          DropdownButtonFormField<String>(
            value: _selectedStatus,
            decoration: const InputDecoration(
              labelText: 'Status',
              border: OutlineInputBorder(),
            ),
            items: const [
              DropdownMenuItem(value: 'O', child: Text('Open')),
              DropdownMenuItem(value: 'P', child: Text('Posted')),
              DropdownMenuItem(value: 'C', child: Text('Cancelled')),
            ],
            onChanged: (val) {
              setState(() {
                _selectedStatus = val;
              });
            },
          ),
          const SizedBox(height: 16),

          // Remarks
          FormBuilderTextField(
            name: 'remarks',
            controller: _remarksController,
            decoration: const InputDecoration(
              labelText: 'Remarks',
              border: OutlineInputBorder(),
            ),
            maxLines: 3,
          ),
        ],
      ),
    );
  }

  Widget _buildDeliveryTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Delivery Number
          FormBuilderTextField(
            name: 'deliveryno',
            controller: _deliverynoController,
            decoration: const InputDecoration(
              labelText: 'Delivery Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Trucker
          FormBuilderTextField(
            name: 'trucker',
            controller: _truckerController,
            decoration: const InputDecoration(
              labelText: 'Trucker',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Plate Number
          FormBuilderTextField(
            name: 'plateno',
            controller: _platenoController,
            decoration: const InputDecoration(
              labelText: 'Plate Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // CV Number
          FormBuilderTextField(
            name: 'cvno',
            controller: _cvnoController,
            decoration: const InputDecoration(
              labelText: 'CV Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Driver
          FormBuilderTextField(
            name: 'driver',
            controller: _driverController,
            decoration: const InputDecoration(
              labelText: 'Driver',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Arrival Date & Time
          InkWell(
            onTap: () => _pickDateTime(
                context, _arrivaldate, (d) => setState(() => _arrivaldate = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Arrival Date & Time',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _arrivaldate == null
                    ? 'dd/mm/yyyy --:--'
                    : DateFormat('dd/MM/yyyy HH:mm').format(_arrivaldate!),
              ),
            ),
          ),
          const SizedBox(height: 16),
          InkWell(
            onTap: () => _pickDateTime(context, _unloadingstart,
                (d) => setState(() => _unloadingstart = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Unloading start',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _unloadingstart == null
                    ? 'dd/mm/yyyy --:--'
                    : DateFormat('dd/MM/yyyy HH:mm').format(_unloadingstart!),
              ),
            ),
          ),
          const SizedBox(height: 16),
          InkWell(
            onTap: () => _pickDateTime(context, _unloadingfinish,
                (d) => setState(() => _unloadingfinish = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Unloading Finish',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _unloadingfinish == null
                    ? 'dd/mm/yyyy --:--'
                    : DateFormat('dd/MM/yyyy HH:mm').format(_unloadingfinish!),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
