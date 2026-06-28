import 'dart:convert';
import 'dart:io';

import 'package:app/models/receipt_model.dart';
import 'package:app/utils/constant.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class Received with ChangeNotifier {
  final List<ReceivedShipment> _items = [];
  int _asInt(dynamic v, {int fallback = 0}) {
    if (v == null) return fallback;
    if (v is int) return v;
    if (v is double) return v.toInt();
    if (v is String) return int.tryParse(v) ?? fallback;
    return fallback;
  }

  List<ReceivedShipment> get receivedShipment {
    return [..._items];
  }

  int get itemCount {
    return _items.length;
  }

  Future<void> itemClear() async {
    _items.clear();
    notifyListeners();
  }

  Future<List<ReceivedShipment>> fetchReceivedShipment({String? search}) async {
    final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);
      final qs = StringBuffer('/mReceived?warehouseId=$warehouseId');
      if (search != null && search.trim().isNotEmpty) {
        qs.write('&search=${Uri.encodeComponent(search.trim())}');
      }
      final response = await fetchApi.get(qs.toString());

      final List<dynamic> data = json.decode(response.body);
      _items.clear();
      _items
          .addAll(data.map((item) => ReceivedShipment.fromJson(item)).toList());
      notifyListeners();
      return _items;
    } else {
      throw Exception('Failed to load received shipments');
    }
  }

  Future<List<ReceivedShipment>> fetchBatchReceipts() async {
    final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);
      final response =
          await fetchApi.get('/batch/receipts?warehouseId=$warehouseId');

      final List<dynamic> data = json.decode(response.body);
      _items.clear();
      _items
          .addAll(data.map((item) => ReceivedShipment.fromJson(item)).toList());
      notifyListeners();
      return _items;
    } else {
      throw Exception('Failed to load batch receipts');
    }
  }

  Future<ReceivedShipment?> postReceivedShipment(
      Map<String, dynamic> payload) async {
    final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);
      final response = await fetchApi.post(
        '/mReceived?warehouseId=$warehouseId',
        json.encode(payload),
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final decoded = json.decode(response.body);
        Map<String, dynamic>? map;
        if (decoded is Map<String, dynamic>) {
          map = decoded;
        } else if (decoded is List &&
            decoded.isNotEmpty &&
            decoded.first is Map) {
          map = Map<String, dynamic>.from(decoded.first as Map);
        }

        if (map != null) {
          final receivedShipment = ReceivedShipment.fromJson(map);
          _items.add(receivedShipment);
          notifyListeners();
          return receivedShipment;
        }

        return null;
      } else {
        final reason = '${response.statusCode}: ${response.body}';
        throw Exception('Failed to post received shipment - $reason');
      }
    } else {
      throw Exception('User data not found');
    }
  }

  Future<ReceivedShipment?> putReceivedShipment(
      int id, Map<String, dynamic> payload) async {
    final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);
      final response = await fetchApi.put(
        '/mReceived/$id?warehouseId=$warehouseId',
        json.encode(payload),
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        final decoded = json.decode(response.body);
        Map<String, dynamic>? map;
        if (decoded is Map<String, dynamic>) {
          map = decoded;
        } else if (decoded is List &&
            decoded.isNotEmpty &&
            decoded.first is Map) {
          map = Map<String, dynamic>.from(decoded.first as Map);
        }
        if (map == null) {
          throw Exception('Invalid update response');
        }
        final updatedShipment = ReceivedShipment.fromJson(map);

        // Update the item in the list
        final index = _items.indexWhere((item) => item.id == id);
        if (index != -1) {
          _items[index] = updatedShipment;
          notifyListeners();
        }
        return updatedShipment;
      } else {
        throw Exception('Failed to update received shipment');
      }
    } else {
      throw Exception('User data not found');
    }
  }

  Future<void> confirmReceivedShipment(int id) async {
    final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);

      final response = await fetchApi.put(
          '/mReceived/confirm/$id?warehouseId=$warehouseId', '');

      if (response.statusCode == 200) {
        _items.removeWhere((item) => item.id == id);
        notifyListeners();
      } else {
        // Try to parse error message if available
        String errorMessage = 'Failed to delete received shipment';
        try {
          if (response.body.isNotEmpty) {
            final errorData = json.decode(response.body);
            errorMessage = errorData['message'] ?? errorMessage;
          }
        } catch (e) {
          // If JSON parsing fails, use the raw body or default message
          errorMessage =
              response.body.isNotEmpty ? response.body : errorMessage;
        }
        throw Exception(errorMessage);
      }
    } else {
      throw Exception('User data not found');
    }
  }

  Future<void> deleteReceivedShipment(int id) async {
   final fetchApi = FetchApi();
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      final warehouseId = _asInt(userData['warehouseId']);

      final response = await fetchApi.put(
          '/mReceived/delete/$id?warehouseId=$warehouseId', '');

      if (response.statusCode == 200) {
        _items.removeWhere((item) => item.id == id);
        notifyListeners();
      } else {
        // Try to parse error message if available
        String errorMessage = 'Failed to delete received shipment';
        try {
          if (response.body.isNotEmpty) {
            final errorData = json.decode(response.body);
            errorMessage = errorData['message'] ?? errorMessage;
          }
        } catch (e) {
          // If JSON parsing fails, use the raw body or default message
          errorMessage =
              response.body.isNotEmpty ? response.body : errorMessage;
        }
        throw Exception(errorMessage);
      }
    } else {
      throw Exception('User data not found');
    }
  }
}
