import 'package:shared_preferences/shared_preferences.dart';

import 'package:agenda_ya/core/constants/app_constants.dart';

class AuthPreferencesService {
  SharedPreferences? _prefs;

  Future<SharedPreferences> _getPrefs() async {
    return _prefs ??= await SharedPreferences.getInstance();
  }

  Future<bool> getRememberSession() async {
    final prefs = await _getPrefs();
    return prefs.getBool(AppConstants.rememberSessionKey) ?? true;
  }

  Future<void> setRememberSession(bool value) async {
    final prefs = await _getPrefs();
    await prefs.setBool(AppConstants.rememberSessionKey, value);
  }

  Future<bool> getBiometricEnabled() async {
    final prefs = await _getPrefs();
    return prefs.getBool(AppConstants.biometricEnabledKey) ?? false;
  }

  Future<void> setBiometricEnabled(bool value) async {
    final prefs = await _getPrefs();
    await prefs.setBool(AppConstants.biometricEnabledKey, value);
  }
}
