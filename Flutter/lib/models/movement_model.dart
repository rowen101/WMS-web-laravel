class MovementItem {
  final int warehouseId;
  final int inventoryId;
  final String labelNo;
  final String itemCode;
  final String description;
  final double quantity;
  final String? lotNum;
  final String quantityUom;
  final DateTime? manufacturingDate;
  final DateTime? expiryDate;
  final String status;
  final String? receiptNo;
  final DateTime createdAt;
  final String? supName;
  final int? receiptDetailId;
  final int labelId;
  final String? inventoryStatus;
  final int locationId;
  final String? locCode;
  final String? locationType;
  final DateTime? receiptDate;

  MovementItem({
    required this.warehouseId,
    required this.inventoryId,
    required this.labelNo,
    required this.itemCode,
    required this.description,
    required this.quantity,
    this.lotNum,
    required this.quantityUom,
    this.manufacturingDate,
    this.expiryDate,
    required this.status,
    this.receiptNo,
    required this.createdAt,
    this.supName,
    this.receiptDetailId,
    required this.labelId,
    this.inventoryStatus,
    required this.locationId,
    this.locCode,
    this.locationType,
    this.receiptDate,
  });

  factory MovementItem.fromJson(Map<String, dynamic> json) {
    int asInt(dynamic v, {int fallback = 0}) {
      if (v == null) return fallback;
      if (v is int) return v;
      if (v is double) return v.toInt();
      if (v is String) return int.tryParse(v) ?? fallback;
      return fallback;
    }

    double asDouble(dynamic v, {double fallback = 0}) {
      if (v == null) return fallback;
      if (v is double) return v;
      if (v is int) return v.toDouble();
      if (v is String) return double.tryParse(v) ?? fallback;
      return fallback;
    }

    return MovementItem(
      warehouseId: asInt(json['warehouse_id']),
      inventoryId: asInt(json['inventory_id']),
      labelNo: json['labelno']?.toString() ?? '',
      itemCode: json['itemcode']?.toString() ?? '',
      description: json['description']?.toString() ?? '',
      quantity: asDouble(json['quantity']),
      lotNum: json['lotnum']?.toString(),
      quantityUom: json['quantityuom']?.toString() ?? '',
      manufacturingDate: DateTime.tryParse(
        json['manufacturingdate']?.toString() ?? '',
      ),
      expiryDate: DateTime.tryParse(
        json['expirydate']?.toString() ?? '',
      ),
      status: json['status']?.toString() ?? '',
      receiptNo: json['receiptno']?.toString(),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ??
          DateTime.fromMillisecondsSinceEpoch(0),
      supName: json['supname']?.toString(),
      receiptDetailId: json['receiptdetail_id'] != null
          ? asInt(json['receiptdetail_id'])
          : null,
      labelId: asInt(json['label_id']),
      inventoryStatus: json['inventorystatus']?.toString(),
      locationId: asInt(json['location_id']),
      locCode: json['loccode']?.toString(),
      locationType: json['locationtype']?.toString(),
      receiptDate: DateTime.tryParse(json['receiptdate']?.toString() ?? ''),
    );
  }
}
