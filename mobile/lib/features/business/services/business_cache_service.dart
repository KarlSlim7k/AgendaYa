import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

import 'package:agenda_ya/data/models/business.dart';
import 'package:agenda_ya/data/models/employee.dart';
import 'package:agenda_ya/data/models/service.dart';

class BusinessSearchCacheSnapshot {
  const BusinessSearchCacheSnapshot({
    required this.businesses,
    required this.meta,
  });

  final List<Business> businesses;
  final Map<String, dynamic> meta;
}

class BusinessCacheService {
  static const String _searchPrefix = 'business_search_cache_v1_';
  static const String _detailPrefix = 'business_detail_cache_v1_';
  static const String _servicePrefix = 'business_services_cache_v1_';
  static const String _employeePrefix = 'business_employees_cache_v1_';
  static const int _maxCacheEntries = 50;

  Future<void> cacheSearchSnapshot({
    required String cacheKey,
    required List<Business> businesses,
    required Map<String, dynamic> meta,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    final data = {
      'businesses': businesses.map((business) => business.toJson()).toList(),
      'meta': meta,
      'cached_at': DateTime.now().toUtc().toIso8601String(),
    };

    await prefs.setString(
      '$_searchPrefix$cacheKey',
      jsonEncode(data),
    );

    await _evictOldEntries(prefs, _searchPrefix);
  }

  Future<void> _evictOldEntries(SharedPreferences prefs, String prefix) async {
    final allKeys = prefs.getKeys().where((k) => k.startsWith(prefix)).toList();
    if (allKeys.length <= _maxCacheEntries) return;

    final entries = <String, DateTime>{};
    for (final key in allKeys) {
      final raw = prefs.getString(key);
      if (raw == null) continue;
      try {
        final decoded = jsonDecode(raw) as Map<String, dynamic>;
        final cachedAt = decoded['cached_at'] is String
            ? DateTime.tryParse(decoded['cached_at'] as String)
            : null;
        if (cachedAt != null) {
          entries[key] = cachedAt;
        }
      } catch (_) {}
    }

    if (entries.length <= _maxCacheEntries) return;

    final sorted = entries.entries.toList()
      ..sort((a, b) => a.value.compareTo(b.value));

    final toRemove = sorted.take(entries.length - _maxCacheEntries).map((e) => e.key);
    for (final key in toRemove) {
      await prefs.remove(key);
    }
  }

  Future<BusinessSearchCacheSnapshot?> readSearchSnapshot(
    String cacheKey,
  ) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString('$_searchPrefix$cacheKey');
    if (raw == null || raw.isEmpty) {
      return null;
    }

    final decoded = jsonDecode(raw) as Map<String, dynamic>;
    final businessesRaw = (decoded['businesses'] as List?) ?? const [];
    final metaRaw = decoded['meta'];

    final businesses = businessesRaw
        .whereType<Map<String, dynamic>>()
        .map(Business.fromJson)
        .toList();

    final meta = metaRaw is Map<String, dynamic>
        ? metaRaw
        : <String, dynamic>{};

    return BusinessSearchCacheSnapshot(
      businesses: businesses,
      meta: meta,
    );
  }

  Future<void> cacheBusinessDetail(Business business) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      '$_detailPrefix${business.id}',
      jsonEncode(business.toJson()),
    );

    await _evictOldEntries(prefs, _detailPrefix);
  }

  Future<Business?> readBusinessDetail(int businessId) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString('$_detailPrefix$businessId');
    if (raw == null || raw.isEmpty) {
      return null;
    }

    final decoded = jsonDecode(raw) as Map<String, dynamic>;
    return Business.fromJson(decoded);
  }

  Future<void> cacheBusinessServices({
    required int businessId,
    required List<Service> services,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      '$_servicePrefix$businessId',
      jsonEncode({
        'cached_at': DateTime.now().toUtc().toIso8601String(),
        'services': services.map((service) => service.toJson()).toList(),
      }),
    );

    await _evictOldEntries(prefs, _servicePrefix);
  }

  Future<List<Service>> readBusinessServices(int businessId) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString('$_servicePrefix$businessId');
    if (raw == null || raw.isEmpty) {
      return const [];
    }

    try {
      final decoded = jsonDecode(raw) as Map<String, dynamic>;
      final servicesRaw = decoded['services'];
      if (servicesRaw is! List) return const [];
      return servicesRaw
          .whereType<Map<String, dynamic>>()
          .map(Service.fromJson)
          .toList();
    } catch (_) {
      return const [];
    }
  }

  Future<void> cacheBusinessEmployees({
    required int businessId,
    required List<Employee> employees,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      '$_employeePrefix$businessId',
      jsonEncode({
        'cached_at': DateTime.now().toUtc().toIso8601String(),
        'employees': employees.map((employee) => employee.toJson()).toList(),
      }),
    );

    await _evictOldEntries(prefs, _employeePrefix);
  }

  Future<List<Employee>> readBusinessEmployees(int businessId) async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString('$_employeePrefix$businessId');
    if (raw == null || raw.isEmpty) {
      return const [];
    }

    try {
      final decoded = jsonDecode(raw) as Map<String, dynamic>;
      final employeesRaw = decoded['employees'];
      if (employeesRaw is! List) return const [];
      return employeesRaw
          .whereType<Map<String, dynamic>>()
          .map(Employee.fromJson)
          .toList();
    } catch (_) {
      return const [];
    }
  }
}
