import 'package:flutter/material.dart';

import 'package:agenda_ya/data/models/available_slot.dart';
import 'package:agenda_ya/data/models/appointment.dart';
import 'package:agenda_ya/data/providers/appointment_service.dart';
import 'package:agenda_ya/features/booking/services/slot_cache_service.dart';
import 'package:agenda_ya/features/notifications/services/notification_coordinator_service.dart';

class AppointmentProvider with ChangeNotifier {
  AppointmentProvider({
    AppointmentService? appointmentService,
    SlotCacheService? slotCacheService,
    NotificationCoordinatorService? notificationCoordinatorService,
  })  : _appointmentService = appointmentService ?? AppointmentService(),
        _slotCacheService = slotCacheService ?? SlotCacheService(),
        _notificationCoordinatorService =
            notificationCoordinatorService ?? NotificationCoordinatorService();

  final AppointmentService _appointmentService;
  final SlotCacheService _slotCacheService;
  final NotificationCoordinatorService _notificationCoordinatorService;
  
  List<Appointment> _appointments = [];
  List<AvailableSlot> _availableSlots = [];
  Appointment? _lastCreatedAppointment;
  bool _isLoading = false;
  bool _isLoadingSlots = false;
  bool _slotsFromCache = false;
  String? _slotsSourceTimezone;
  String? _errorMessage;
  String? _successMessage;

  List<Appointment> get appointments => _appointments;
  List<AvailableSlot> get availableSlots => _availableSlots;
  Appointment? get lastCreatedAppointment => _lastCreatedAppointment;
  bool get isLoading => _isLoading;
  bool get isLoadingSlots => _isLoadingSlots;
  bool get slotsFromCache => _slotsFromCache;
  String? get slotsSourceTimezone => _slotsSourceTimezone;
  String? get errorMessage => _errorMessage;
  String? get successMessage => _successMessage;

  List<Appointment> get upcomingAppointments => _appointments
      .where((apt) =>
          !apt.isCancelled &&
          !apt.isCompleted &&
          apt.fechaHoraInicio.isAfter(DateTime.now()))
      .toList()
    ..sort((a, b) => a.fechaHoraInicio.compareTo(b.fechaHoraInicio));

  List<Appointment> get pastAppointments => _appointments
      .where((apt) => apt.isCancelled || apt.isCompleted || apt.fechaHoraInicio.isBefore(DateTime.now()))
      .toList()
    ..sort((a, b) => b.fechaHoraInicio.compareTo(a.fechaHoraInicio));

  Future<void> loadMyAppointments({
    String? estado,
    bool? futuras,
    bool? pasadas,
    bool showLoading = true,
  }) async {
    if (showLoading) {
      _isLoading = true;
    }
    _errorMessage = null;
    notifyListeners();

    try {
      _appointments = await _appointmentService.getMyAppointments(
        estado: estado,
        futuras: futuras,
        pasadas: pasadas,
      );

      await _notificationCoordinatorService.onAppointmentsSynced(_appointments);

      if (_lastCreatedAppointment != null) {
        final current = findAppointmentById(_lastCreatedAppointment!.id);
        if (current != null) {
          _lastCreatedAppointment = current;
        }
      }
    } catch (e) {
      _errorMessage = e.toString().replaceAll('Exception: ', '');
    } finally {
      if (showLoading) {
        _isLoading = false;
      }
      notifyListeners();
    }
  }

  Future<bool> createAppointment({
    required int businessId,
    required int serviceId,
    required int employeeId,
    required DateTime fechaHoraInicio,
    String? notasCliente,
    Map<String, dynamic>? customData,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final appointment = await _appointmentService.createAppointment(
        businessId: businessId,
        serviceId: serviceId,
        employeeId: employeeId,
        fechaHoraInicio: fechaHoraInicio,
        notasCliente: notasCliente,
        customData: customData,
      );

      _appointments.insert(0, appointment);
      _lastCreatedAppointment = appointment;

      await _slotCacheService.invalidateForBooking(
        businessId: businessId,
        serviceId: serviceId,
        appointmentDate: fechaHoraInicio,
      );
      _removeBookedSlot(
        appointmentStartAt: fechaHoraInicio,
        employeeId: employeeId,
      );

      await _notificationCoordinatorService.onAppointmentConfirmed(appointment);

      _successMessage = 'Cita creada exitosamente';
      _isLoading = false;
      notifyListeners();
      return true;
    } catch (e) {
      _errorMessage = e.toString().replaceAll('Exception: ', '');
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> cancelAppointment(int appointmentId, {String? motivo}) async {
    _isLoading = true;
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();

    try {
      final updatedAppointment = await _appointmentService.cancelAppointment(
        appointmentId,
        motivoCancelacion: motivo,
      );

      final index = _appointments.indexWhere((apt) => apt.id == appointmentId);
      if (index != -1) {
        _appointments[index] = updatedAppointment;
      }

      if (_lastCreatedAppointment?.id == appointmentId) {
        _lastCreatedAppointment = updatedAppointment;
      }

      await _notificationCoordinatorService.onAppointmentCancelled(
        updatedAppointment,
      );

      _successMessage = 'Cita cancelada exitosamente';
      _isLoading = false;
      notifyListeners();
      return true;
    } catch (e) {
      _errorMessage = e.toString().replaceAll('Exception: ', '');
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<void> loadAvailableSlots({
    required int businessId,
    required int serviceId,
    required DateTime fechaInicio,
    DateTime? fechaFin,
    int? employeeId,
    bool forceRefresh = false,
  }) async {
    final rangeStart = DateTime(
      fechaInicio.year,
      fechaInicio.month,
      fechaInicio.day,
    );
    final rangeEnd = DateTime(
      (fechaFin ?? fechaInicio).year,
      (fechaFin ?? fechaInicio).month,
      (fechaFin ?? fechaInicio).day,
    );

    bool hasCachedData = false;

    if (!forceRefresh) {
      try {
        final cached = await _slotCacheService.readSlots(
          businessId: businessId,
          serviceId: serviceId,
          rangeStart: rangeStart,
          rangeEnd: rangeEnd,
          employeeId: employeeId,
        );

        if (cached != null && cached.slots.isNotEmpty) {
          _availableSlots = cached.slots;
          _slotsSourceTimezone = cached.sourceTimezone;
          _slotsFromCache = true;
          hasCachedData = true;
        }
      } catch (_) {}
    }

    if (!hasCachedData) {
      _isLoadingSlots = true;
      _errorMessage = null;
      notifyListeners();
    }

    try {
      final freshSlots = await _appointmentService.getAvailableSlots(
        businessId: businessId,
        serviceId: serviceId,
        fechaInicio: rangeStart,
        fechaFin: rangeEnd,
        employeeId: employeeId,
      );

      _availableSlots = freshSlots;
      _slotsSourceTimezone =
          freshSlots.isNotEmpty ? freshSlots.first.sourceTimezone : null;
      _slotsFromCache = false;

      try {
        await _slotCacheService.writeSlots(
          businessId: businessId,
          serviceId: serviceId,
          rangeStart: rangeStart,
          rangeEnd: rangeEnd,
          employeeId: employeeId,
          sourceTimezone: _slotsSourceTimezone,
          slots: _availableSlots,
        );
      } catch (_) {}
    } catch (e) {
      if (!hasCachedData) {
        _errorMessage = e.toString().replaceAll('Exception: ', '');
      }
    } finally {
      _isLoadingSlots = false;
      notifyListeners();
    }
  }

  void _removeBookedSlot({
    required DateTime appointmentStartAt,
    required int employeeId,
  }) {
    if (_availableSlots.isEmpty) {
      return;
    }

    final bookedUtc = appointmentStartAt.isUtc
        ? appointmentStartAt
        : appointmentStartAt.toUtc();

    _availableSlots = _availableSlots.where((slot) {
      if (slot.employeeId != employeeId) {
        return true;
      }
      final slotUtc = slot.startAt.isUtc ? slot.startAt : slot.startAt.toUtc();
      return slotUtc.millisecondsSinceEpoch != bookedUtc.millisecondsSinceEpoch;
    }).toList();
  }

  void clearMessages() {
    _errorMessage = null;
    _successMessage = null;
    notifyListeners();
  }

  Appointment? findAppointmentById(int appointmentId) {
    try {
      return _appointments.firstWhere((appointment) => appointment.id == appointmentId);
    } catch (_) {
      return null;
    }
  }

  Future<Appointment?> refreshAppointmentById(int appointmentId) async {
    await loadMyAppointments(showLoading: false);
    return findAppointmentById(appointmentId);
  }
}
