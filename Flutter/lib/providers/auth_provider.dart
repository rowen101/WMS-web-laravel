import 'dart:io' show HttpClient, X509Certificate;
import 'package:app/providers/app_config.dart';
import 'package:app/utils/constant.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';
import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:flutter/foundation.dart' show kIsWeb;

class Access with ChangeNotifier {
  String? uri;

  Access({this.uri});

  Access.fromJson(Map<String, dynamic> json) {
    uri = json['uri'];
  }

  Map<String, dynamic> toJson() {
    final Map<String, dynamic> data = <String, dynamic>{};
    data['uri'] = uri;
    return data;
  }
}

class AuthProvider with ChangeNotifier {
  static final http.Client _client = _createHttpClient();

  static http.Client _createHttpClient() {
    if (kIsWeb) {
      return http.Client();
    } else {
      final ioc = HttpClient();
      if (AppConfig.allowBadCertificates) {
        ioc.badCertificateCallback =
            (X509Certificate cert, String host, int port) => true;
      }
      return IOClient(ioc);
    }
  }

  // This now shows localhost for Android/iOS and actual address for Windows
  Future<String> get serverAddress async {
    return '${await AppConfig.getServerAddress()}:${await AppConfig.getServerPort()}';
  }

  // This always uses the real address for connections
  Future<String> get _connectionUrl async {
    final address = await AppConfig.getServerAddress();
    return "$address/api";
  }

  int? _userId;
  String? _username;
  String? _email;
  String? _token;
  int? _warehouseId;
  String? _warehouseName;
  String? _lastError;

  int? get userId => _userId;
  String? get username => _username;
  String? get email => _email;
  String? get token => _token;
  int? get warehouseId => _warehouseId;
  String? get warehouseName => _warehouseName;
  String? get lastError => _lastError;

  void resetUserId() {
    _userId = null;
    notifyListeners();
  }

  void setUserData(int userId, String username, String email) {
    _userId = userId;
    _username = username;
    _email = email;
    notifyListeners();
  }

  Future<void> autoLogin() async {
    final prefs = await SharedPreferences.getInstance();
    var getUserData = prefs.getString(USER_DATA);
    if (getUserData != null) {
      final userData = json.decode(getUserData);
      _userId = userData['userId'];
      _username = userData['username'];
      _email = userData['email'];
      _token = userData['token'];
      _warehouseId = userData['warehouseId'];
      _warehouseName = userData['warehouseName'];

      if (_warehouseId != null &&
          _token != null &&
          !_isProbablyWarehouseCode(_warehouseName)) {
        final baseApiUri = _getBaseApiUriFromPrefs(prefs);
        if (baseApiUri != null) {
          final code = await _fetchWarehouseCode(
            baseApiUri: baseApiUri,
            token: _token!,
            warehouseId: _warehouseId!,
          );
          if (code != null && code.isNotEmpty) {
            _warehouseName = code;
            userData['warehouseName'] = code;
            await prefs.setString(USER_DATA, json.encode(userData));
          }
        }
      }
      notifyListeners();
    }
  }

  Future<bool> verifyUser(String usernameOrEmail) async {
    try {
      final value = usernameOrEmail.trim();
      final uri = Uri.parse(await _connectionUrl);
      final response = await _client.post(
        Uri.parse('$uri/mAuth/verify-user'),
        headers: {'Content-Type': 'application/json; charset=UTF-8'},
        body: json.encode({'usernameOrEmail': value}),
      );

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        _userId = data['userId'];
        _username = data['username']; // Make sure to set username if available
        _email = data['email']; // Make sure to set email if available
        _lastError = null;
        notifyListeners();
        return true;
      }
      try {
        final data = json.decode(response.body);
        final errors = data['errors'];
        if (errors is Map &&
            errors['auth'] is List &&
            errors['auth'].isNotEmpty) {
          _lastError = errors['auth'][0]?.toString();
        } else {
          if (data.containsKey('debug_userId')) {
            _lastError =
                "${data['message']}\nDebug: ID=${data['debug_userId']}, User=${data['debug_identifier']}";
          } else {
            _lastError = data['message']?.toString();
          }
        }
      } catch (_) {
        _lastError = 'Verification failed (${response.statusCode})';
      }
      return false;
    } catch (e) {
      _lastError = e.toString();
      return false;
    }
  }

  Future<bool> login(String password) async {
    if (_userId == null) return false;
    final prefs = await SharedPreferences.getInstance();
    try {
      final uri = Uri.parse(await _connectionUrl); // Use connection URL
      final value = password.trim();
      final response = await _client.post(
        Uri.parse('$uri/mAuth/login'),
        headers: {'Content-Type': 'application/json; charset=UTF-8'},
        body: json.encode({
          'userId': _userId,
          'usernameOrEmail': _email ?? _username,
          'password': value
        }),
      );

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        _token = data['token'];
        _username = data['userName'];
        _email = data['email'];
        _warehouseId = data['warehouseId'];
        _warehouseName = data['warehouseName'];
        _lastError = null;

        if (_warehouseId != null &&
            _token != null &&
            !_isProbablyWarehouseCode(_warehouseName)) {
          final code = await _fetchWarehouseCode(
            baseApiUri: uri,
            token: _token!,
            warehouseId: _warehouseId!,
          );
          if (code != null && code.isNotEmpty) {
            _warehouseName = code;
          }
        }

        final userDetail = json.encode({
          'userId': _userId,
          'username': _username,
          'email': _email,
          'warehouseId': _warehouseId,
          'warehouseName': _warehouseName,
          'token': _token,
        });

        await prefs.setString(USER_DATA, userDetail);
        await prefs.setString(ACCESS_DB, uri.toString());

        notifyListeners();
        return true;
      }
      try {
        final data = json.decode(response.body);
        final errors = data['errors'];
        if (errors is Map &&
            errors['auth'] is List &&
            errors['auth'].isNotEmpty) {
          _lastError = errors['auth'][0]?.toString();
        } else if (errors != null) {
          _lastError = errors.toString();
        } else {
          _lastError = data['message']?.toString();
        }
      } catch (_) {
        _lastError = 'Login failed (${response.statusCode})';
      }
      return false;
    } catch (e) {
      _lastError = e.toString();
      return false;
    }
  }

  void logout() async {
    _userId = null;
    _username = null;
    _email = null;
    _token = null;

    final prefs = await SharedPreferences.getInstance();

    // Remove the entire USER_DATA entry (more thorough)
    await prefs.remove(USER_DATA);
    await prefs.remove(ACCESS_DB);
    notifyListeners();
  }

  Future<String?> getWarehouseName() async {
    final prefs = await SharedPreferences.getInstance();
    final userDataStr = prefs.getString(USER_DATA);
    if (userDataStr != null) {
      final userData = json.decode(userDataStr);
      return userData['warehouseName'] as String?;
    }
    return null;
  }

  Future<void> setWarehouse(int warehouseId, String warehouseName) async {
    _warehouseId = warehouseId;
    _warehouseName = warehouseName;

    final prefs = await SharedPreferences.getInstance();
    final userDataStr = prefs.getString(USER_DATA);
    if (userDataStr != null) {
      final userData = json.decode(userDataStr);
      userData['warehouseId'] = warehouseId;
      userData['warehouseName'] = warehouseName;
      await prefs.setString(USER_DATA, json.encode(userData));
    }

    notifyListeners();
  }

  bool _isProbablyWarehouseCode(String? value) {
    final v = value?.trim() ?? '';
    if (v.isEmpty) return false;
    if (v.contains(' ') || v.contains('-')) return false;
    return v.length <= 20;
  }

  Uri? _getBaseApiUriFromPrefs(SharedPreferences prefs) {
    final raw = prefs.getString(ACCESS_DB);
    if (raw == null || raw.trim().isEmpty) return null;
    final trimmed = raw.trim();
    try {
      if (trimmed.startsWith('{')) {
        final decoded = json.decode(trimmed);
        if (decoded is Map<String, dynamic>) {
          final access = Access.fromJson(decoded);
          if ((access.uri ?? '').trim().isNotEmpty) {
            return Uri.parse(access.uri!.trim());
          }
        }
      }
    } catch (_) {}
    try {
      return Uri.parse(trimmed);
    } catch (_) {
      return null;
    }
  }

  Future<String?> _fetchWarehouseCode({
    required Uri baseApiUri,
    required String token,
    required int warehouseId,
  }) async {
    try {
      final url = Uri.parse('${baseApiUri.toString()}/user/warehouses');
      final response = await _client.get(url, headers: {
        'Content-Type': 'application/json; charset=UTF-8',
        'Authorization': 'Bearer $token',
      });
      if (response.statusCode != 200) return null;

      final decoded = json.decode(response.body);
      final List<dynamic>? list = decoded is List
          ? decoded
          : decoded is Map<String, dynamic> && decoded['data'] is List
              ? (decoded['data'] as List).cast<dynamic>()
              : null;
      if (list == null) return null;

      for (final item in list) {
        if (item is! Map) continue;
        final idValue = item['id'];
        final int? id =
            idValue is int ? idValue : int.tryParse(idValue?.toString() ?? '');
        if (id != warehouseId) continue;
        final code = item['code']?.toString().trim();
        if (code != null && code.isNotEmpty) return code;
        return null;
      }
      return null;
    } catch (_) {
      return null;
    }
  }
}
