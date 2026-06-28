import 'dart:convert';
import 'dart:io' show HttpClient, X509Certificate;
import 'package:app/providers/app_config.dart';
import 'package:app/providers/auth_provider.dart';
import 'package:app/utils/constant.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';
import 'package:flutter/foundation.dart' show kIsWeb;

class FetchApi {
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

  Future<String> getUrl() async {
    final prefs = await SharedPreferences.getInstance();
    var getAccessData = prefs.getString(ACCESS_DB);
    Access access = Access.fromJson(jsonDecode(getAccessData!));
    String strUrl = access.uri.toString();

    return strUrl;
  }

  Future<dynamic> post(String? queryString, var data) async {
    final prefs = await SharedPreferences.getInstance();

    var getAccessData = prefs.getString(ACCESS_DB);
    var getUserData = prefs.getString(USER_DATA);

    final userData = json.decode(getUserData!);

    String strUrl;
    try {
      Access access = Access.fromJson(jsonDecode(getAccessData!));
      strUrl = access.uri.toString();
    } catch (e) {
      // Fallback: if getAccessData is not JSON, assume it is the URL string itself
      // or handle the error gracefully.
      print("Error decoding ACCESS_DB: $e. Using raw value.");
      strUrl = getAccessData!;
      // Remove quotes if present (sometimes strings are stored with quotes)
      if (strUrl.startsWith('"') && strUrl.endsWith('"')) {
        strUrl = strUrl.substring(1, strUrl.length - 1);
      }
    }

    // Ensure no double slashes when appending query string
    if (queryString.toString().isNotEmpty) {
      if (strUrl.endsWith('/') && queryString.toString().startsWith('/')) {
        strUrl = strUrl + queryString.toString().substring(1);
      } else if (!strUrl.endsWith('/') &&
          !queryString.toString().startsWith('/')) {
        strUrl = strUrl + '/' + queryString.toString();
      } else {
        strUrl = strUrl + queryString.toString();
      }
    }

    print("Fetching URL: $strUrl"); // Debug print

    final url = Uri.parse(strUrl);
    final request = http.Request('POST', url)
      ..headers.addAll({
        "Content-Type": "application/json",
        "Accept": "application/json",
        'Authorization': "Bearer " + userData['token'],
      })
      ..body = data;

    // Use followRedirects: false to debug if it's a redirect issue
    request.followRedirects = false;

    final streamedResponse = await _client.send(request);
    final response = await http.Response.fromStream(streamedResponse);

    if (response.statusCode == 301 || response.statusCode == 302) {
      print("Redirect detected to: ${response.headers['location']}");
      // Manually follow or handle redirect if needed, but for API it shouldn't happen.
      // This confirms if it's a redirect loop or incorrect URL.
    }

    if (response.statusCode == 403 && response.body.toString() == 'Forbidden') {
      await renewToken().then((_) => post(queryString, data));
    } else if (response.statusCode == 200 &&
        response.headers['content-type']?.contains('text/html') == true) {
      // If we got a 200 OK but HTML content (like your error message showed),
      // it might be a server misconfiguration or proxy issue.
      // However, your error "FormatException: SyntaxError: Unexpected token 'h', "http://192"..."
      // suggests the body IS the URL or something weird.
      // Let's print it to be sure.
      print("API Response Body: ${response.body}");
    }

    return response;
  }

  Future<dynamic> put(String? queryString, var data) async {
    final prefs = await SharedPreferences.getInstance();

    var getAccessData = prefs.getString(ACCESS_DB);
    var getUserData = prefs.getString(USER_DATA);

    final userData = json.decode(getUserData!);

    String strUrl;
    try {
      Access access = Access.fromJson(jsonDecode(getAccessData!));
      strUrl = access.uri.toString();
    } catch (e) {
      strUrl = getAccessData ?? '';
      if (strUrl.startsWith('"') && strUrl.endsWith('"')) {
        strUrl = strUrl.substring(1, strUrl.length - 1);
      }
    }

    if (queryString.toString().isNotEmpty) {
      if (strUrl.endsWith('/') && queryString.toString().startsWith('/')) {
        strUrl = strUrl + queryString.toString().substring(1);
      } else if (!strUrl.endsWith('/') &&
          !queryString.toString().startsWith('/')) {
        strUrl = strUrl + '/' + queryString.toString();
      } else {
        strUrl = strUrl + queryString.toString();
      }
    }

    final url = Uri.parse(strUrl);
    final response = await _client.put(url,
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          'Authorization': "Bearer " + userData['token'],
        },
        body: data);

    if (response.statusCode == 403 && response.body.toString() == 'Forbidden') {
      //renewToken().then((_) => put(queryString, data));
    }

    return response;
  }

  Future<dynamic> delete(String? queryString) async {
    final prefs = await SharedPreferences.getInstance();

    var getAccessData = prefs.getString(ACCESS_DB);
    var getUserData = prefs.getString(USER_DATA);

    final userData = json.decode(getUserData!);

    String strUrl;
    try {
      Access access = Access.fromJson(jsonDecode(getAccessData!));
      strUrl = access.uri.toString();
    } catch (e) {
      strUrl = getAccessData ?? '';
      if (strUrl.startsWith('"') && strUrl.endsWith('"')) {
        strUrl = strUrl.substring(1, strUrl.length - 1);
      }
    }

    if (queryString.toString().isNotEmpty) {
      if (strUrl.endsWith('/') && queryString.toString().startsWith('/')) {
        strUrl = strUrl + queryString.toString().substring(1);
      } else if (!strUrl.endsWith('/') &&
          !queryString.toString().startsWith('/')) {
        strUrl = strUrl + '/' + queryString.toString();
      } else {
        strUrl = strUrl + queryString.toString();
      }
    }

    final url = Uri.parse(strUrl);
    final response = await _client.delete(url, headers: {
      "Content-Type": "application/json",
      "Accept": "application/json",
      'Authorization': "Bearer " + userData['token'],
    });

    if (response.statusCode == 403 && response.body.toString() == 'Forbidden') {
      //renewToken().then((_) => delete(queryString));
    }

    return response;
  }

  Future<dynamic> customPost(String? strUrl, var data) async {
    final url = Uri.parse(strUrl.toString());
    final response = await _client.post(url,
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          'Authorization': "Bearer ",
        },
        body: data);

    if (response.statusCode == 403 && response.body.toString() == 'Forbidden') {
      //renewToken().then((_) => customPost(strUrl, data));
    }

    return response;
  }

  Future<dynamic> get(String? queryString) async {
    try {
      final prefs = await SharedPreferences.getInstance();

      var getAccessData = prefs.getString(ACCESS_DB);
      var getUserData = prefs.getString(USER_DATA);

      if (getAccessData == null || getUserData == null) {
        throw Exception('Access or user data not found in SharedPreferences');
      }

      final userData = json.decode(getUserData);

      //Access access = Access.fromJson(jsonDecode(getAccessData));

      String strUrl = getAccessData.toString();
      if (queryString != null && queryString.isNotEmpty) {
        strUrl = strUrl + queryString;
      }

      final url = Uri.parse(strUrl);

      final response = await _client.get(url, headers: {
        "Content-Type": "application/json; charset=UTF-8",
        "Accept": "application/json",
        'Authorization': "Bearer " + userData['token'],
      });

      if (response.statusCode == 403 &&
          response.body.toString() == 'Forbidden') {
        await renewToken().then((_) => get(queryString));
      }

      return response;
    } catch (error) {
      rethrow;
    }
  }

  Future<void> renewToken() async {
    final prefs = await SharedPreferences.getInstance();

    var getAccessData = prefs.getString(ACCESS_DB);
    var getUserData = prefs.getString(USER_DATA);

    final userData = json.decode(getUserData!);

    Access access = Access.fromJson(jsonDecode(getAccessData!));

    String strUrl = access.uri.toString() + '/api/renew-token';

    final url = Uri.parse(strUrl);
    Map data = {"token": userData['refreshToken']};
    final response = await _client.post(url, body: data);

    final responseData = json.decode(response.body);

    final userAccess = json.encode(
      {
        'accessToken': responseData['accessToken'],
        'refreshToken': responseData['refreshToken'],
        'userInfo': userData['userInfo'],
      },
    );
    prefs.setString(USER_DATA, userAccess);
  }
}
