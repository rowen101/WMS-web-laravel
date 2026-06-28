import 'dart:convert';
import 'package:app/models/movement_model.dart';
import 'package:app/utils/fetch_api.dart';
import 'package:flutter/material.dart';

class MovementProvider with ChangeNotifier {
  List<MovementItem> _items = [];

  List<MovementItem> get items => [..._items];

  Future<void> fetchPutawayItems() async {
    final fetchApi = FetchApi();
    final response = await fetchApi.get('/movement/putaway');
    if (response.statusCode == 200) {
      final List<dynamic> data = json.decode(response.body);
      _items = data.map((item) => MovementItem.fromJson(item)).toList();
      notifyListeners();
    } else {
      throw Exception('Failed to load putaway items');
    }
  }

  Future<void> fetchStockTransferItems() async {
    final fetchApi = FetchApi();
    final response = await fetchApi.get('/movement/stock-transfer');
    if (response.statusCode == 200) {
      final List<dynamic> data = json.decode(response.body);
      _items = data.map((item) => MovementItem.fromJson(item)).toList();
      notifyListeners();
    } else {
      throw Exception('Failed to load stock transfer items');
    }
  }

  Future<void> fetchStockIssuanceItems() async {
    final fetchApi = FetchApi();
    final response = await fetchApi.get('/movement/stock-issuance');
    if (response.statusCode == 200) {
      final List<dynamic> data = json.decode(response.body);
      _items = data.map((item) => MovementItem.fromJson(item)).toList();
      notifyListeners();
    } else {
      throw Exception('Failed to load stock issuance items');
    }
  }

  Future<void> fetchStockTransferByLocationItems() async {
    final fetchApi = FetchApi();
    final response = await fetchApi.get('/movement/stock-transfer-location');
    if (response.statusCode == 200) {
      final List<dynamic> data = json.decode(response.body);
      _items = data.map((item) => MovementItem.fromJson(item)).toList();
      notifyListeners();
    } else {
      throw Exception('Failed to load stock transfer by location items');
    }
  }

  Future<void> fetchStockTransferByBatchItems() async {
    final fetchApi = FetchApi();
    final response = await fetchApi.get('/movement/stock-transfer');
    if (response.statusCode == 200) {
      final List<dynamic> data = json.decode(response.body);
      _items = data.map((item) => MovementItem.fromJson(item)).toList();
      notifyListeners();
    } else {
      throw Exception('Failed to load stock transfer by batch items');
    }
  }

  void search(String query) {
    if (query.isEmpty) {
      // Logic for searching/filtering if needed on client side
      // However, usually we should re-fetch from API with query if required
    }
  }
}
