import 'package:app/models/receipt_model.dart';
import 'package:app/providers/received_shipment.dart';
import 'package:flutter/material.dart';
import 'package:flutter_form_builder/flutter_form_builder.dart';
import 'package:form_builder_validators/form_builder_validators.dart';
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;

class EditForm extends StatefulWidget {
  final ReceivedShipment receipt;
  const EditForm({super.key, required this.receipt});

  @override
  State<EditForm> createState() => _EditFormState();
}

class _EditFormState extends State<EditForm> {
  final _formKey = GlobalKey<FormBuilderState>();
  Received receiptHandler = Received();
  late http.Response response;

  // Date controllers - directly assign since they're already DateTime objects
  DateTime? _receiptdate;
  DateTime? _documentdate;
  DateTime? _arrivaldate;
  DateTime? _unloadingstart;
  DateTime? _unloadingfinish;

  // Status
  String? _selectedStatus;
  List<String> _statusOptions = ['O', 'P', 'C'];

  // Supplier
  String? _selectedSupplierName;

  @override
  void initState() {
    super.initState();
    _selectedStatus = widget.receipt.status;
    
    // Directly assign the DateTime objects (no parsing needed)
    _receiptdate = widget.receipt.receiptdate;
    _documentdate = widget.receipt.documentdate;
    _arrivaldate = widget.receipt.arrivaldate;
    _unloadingstart = widget.receipt.unloadingstart;
    _unloadingfinish = widget.receipt.unloadingfinish;

    // Set supplier name from receipt
    _selectedSupplierName = widget.receipt.supname;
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

  Future<void> _updateReceipt() async {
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

        // Add status if changed
        if (_selectedStatus != null) {
          payload['status'] = _selectedStatus;
        }

        // Supplier name is already in formData from the hidden field
        // or we can add it explicitly
        payload['supname'] = _selectedSupplierName;

        await receiptHandler.putReceivedShipment(
            widget.receipt.id, payload);

        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Receipt updated successfully')),
          );
          Navigator.pop(context, true);
        }
      } catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Error updating receipt: $e')),
          );
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Edit Received Shipment'),
          backgroundColor: const Color.fromARGB(255, 15, 148, 20),
          foregroundColor: Colors.white,
          actions: [
            IconButton(
              icon: const Icon(Icons.save),
              onPressed: _updateReceipt,
              tooltip: 'Update',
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
          initialValue: {
            'receiptno': widget.receipt.receiptno,
            'referenceno': widget.receipt.referenceno,
            'documentno': widget.receipt.documentno,
            'supname': widget.receipt.supname, // Add supname to initial values
            'deliveryno': widget.receipt.deliveryno,
            'trucker': widget.receipt.trucker,
            'plateno': widget.receipt.plateno,
            'cvno': widget.receipt.cvno,
            'driver': widget.receipt.driver,
            'remarks': widget.receipt.remarks,
          },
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
          // Receipt No - Read Only
          FormBuilderTextField(
            name: 'receiptno',
            decoration: InputDecoration(
              labelText: 'Receipt No',
              hintText: 'Auto Generate',
              border: const OutlineInputBorder(),
              filled: true,
              fillColor: Theme.of(context).disabledColor.withOpacity(0.1),
              disabledBorder: OutlineInputBorder(
                borderSide: BorderSide(color: Theme.of(context).dividerColor),
              ),
            ),
            style: Theme.of(context).textTheme.bodyLarge,
            readOnly: true,
            enabled: false,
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
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ),
          ),
          const SizedBox(height: 16),

          // PO Number (Placeholder - Read Only)
          DropdownButtonFormField<String>(
            decoration: InputDecoration(
              labelText: 'PO Number',
              border: const OutlineInputBorder(),
              filled: true,
              fillColor: Theme.of(context).disabledColor.withOpacity(0.1),
              disabledBorder: OutlineInputBorder(
                borderSide: BorderSide(color: Theme.of(context).dividerColor),
              ),
            ),
            items: const [], // Empty list for read-only
            onChanged: null, // null makes it read-only
            value: null,
            style: Theme.of(context).textTheme.bodyLarge,
            hint: Text(
              'No PO selected',
              style: Theme.of(context).textTheme.bodyLarge,
            ),
          ),
          const SizedBox(height: 16),

          // Supplier - Read Only TextField (since no supplierId)
          FormBuilderTextField(
            name: 'supname',
            decoration: InputDecoration(
              labelText: 'Supplier',
              border: const OutlineInputBorder(),
              filled: true,
              fillColor: Theme.of(context).disabledColor.withOpacity(0.1),
              disabledBorder: OutlineInputBorder(
                borderSide: BorderSide(color: Theme.of(context).dividerColor),
              ),
            ),
            style: Theme.of(context).textTheme.bodyLarge,
            readOnly: true,
            enabled: false,
          ),
          const SizedBox(height: 16),

          // Reference Number
          FormBuilderTextField(
            name: 'referenceno',
            decoration: const InputDecoration(
              labelText: 'Reference Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Document Number
          FormBuilderTextField(
            name: 'documentno',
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
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Status - Read Only Dropdown
          DropdownButtonFormField<String>(
            value: _selectedStatus,
            decoration: InputDecoration(
              labelText: 'Status',
              border: const OutlineInputBorder(),
              filled: true,
              fillColor: Theme.of(context).disabledColor.withOpacity(0.1),
              disabledBorder: OutlineInputBorder(
                borderSide: BorderSide(color: Theme.of(context).dividerColor),
              ),
            ),
            items: _statusOptions.map((String value) {
              String displayText;
              switch (value) {
                case 'O':
                  displayText = 'Open';
                  break;
                case 'P':
                  displayText = 'Posted';
                  break;
                case 'C':
                  displayText = 'Cancelled';
                  break;
                default:
                  displayText = value;
              }
              return DropdownMenuItem<String>(
                value: value,
                child: Text(
                  displayText,
                  style: Theme.of(context).textTheme.bodyLarge,
                ),
              );
            }).toList(),
            onChanged: null,
            isExpanded: true,
            style: Theme.of(context).textTheme.bodyLarge,
            icon: Icon(Icons.arrow_drop_down, color: Theme.of(context).disabledColor),
          ),
          const SizedBox(height: 16),

          // Remarks
          FormBuilderTextField(
            name: 'remarks',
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
            decoration: const InputDecoration(
              labelText: 'Delivery Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Trucker
          FormBuilderTextField(
            name: 'trucker',
            decoration: const InputDecoration(
              labelText: 'Trucker',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Plate Number
          FormBuilderTextField(
            name: 'plateno',
            decoration: const InputDecoration(
              labelText: 'Plate Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // CV Number
          FormBuilderTextField(
            name: 'cvno',
            decoration: const InputDecoration(
              labelText: 'CV Number',
              border: OutlineInputBorder(),
            ),
          ),
          const SizedBox(height: 16),

          // Driver
          FormBuilderTextField(
            name: 'driver',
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
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Unloading Start
          InkWell(
            onTap: () => _pickDateTime(context, _unloadingstart,
                (d) => setState(() => _unloadingstart = d)),
            child: InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Unloading Start',
                border: OutlineInputBorder(),
                suffixIcon: Icon(Icons.calendar_today),
              ),
              child: Text(
                _unloadingstart == null
                    ? 'dd/mm/yyyy --:--'
                    : DateFormat('dd/MM/yyyy HH:mm').format(_unloadingstart!),
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Unloading Finish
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
                style: Theme.of(context).textTheme.bodyLarge,
              ),
            ),
          ),
        ],
      ),
    );
  }
}