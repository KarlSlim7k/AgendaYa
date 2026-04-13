import 'package:agenda_ya/main.dart' as app;
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

/// Test E2E del flujo de reserva de citas.
///
/// El flujo usa esperas activas sobre estados de pantalla para evitar
/// falsos negativos por latencia del backend o render tardío.
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  const businessListGridKey = Key('business-list-grid');
  const businessListErrorKey = Key('business-list-error');
  const businessListEmptyKey = Key('business-list-empty');
  const businessListLoadingKey = Key('business-list-loading');
  const businessListSearchFieldKey = Key('business-list-search-field');
  const businessDetailContentKey = Key('business-detail-content');
  const businessDetailErrorKey = Key('business-detail-error');
  const bookingConfirmButtonKey = Key('booking-confirm-button');

  setUpAll(() async {
    Intl.defaultLocale = 'es_MX';
    await initializeDateFormatting('es_MX', null);
  });

  Finder findBusinessCards() {
    return find.byWidgetPredicate(
      (widget) =>
          widget.key is ValueKey &&
          (widget.key as ValueKey).value is String &&
          ((widget.key as ValueKey).value as String).startsWith('business-card-'),
      description: 'business cards',
    );
  }

  Finder findReserveButtons() {
    return find.byWidgetPredicate(
      (widget) =>
          widget.key is ValueKey &&
          (widget.key as ValueKey).value is String &&
          ((widget.key as ValueKey).value as String)
              .startsWith('service-reserve-button-'),
      description: 'service reserve buttons',
    );
  }

  Future<void> pumpUntil(
    WidgetTester tester,
    bool Function() condition, {
    Duration timeout = const Duration(seconds: 15),
    Duration step = const Duration(milliseconds: 250),
    required String reason,
  }) async {
    if (condition()) {
      return;
    }

    final end = DateTime.now().add(timeout);
    while (DateTime.now().isBefore(end)) {
      await tester.pump(step);
      if (condition()) {
        return;
      }
    }

    await tester.pump(step);
    expect(condition(), isTrue, reason: reason);
  }

  String describeBusinessListState() {
    if (find.byKey(businessListLoadingKey).evaluate().isNotEmpty) {
      return 'loading';
    }

    if (find.byKey(businessListErrorKey).evaluate().isNotEmpty) {
      return 'error';
    }

    if (find.byKey(businessListEmptyKey).evaluate().isNotEmpty) {
      return 'empty';
    }

    if (find.byKey(businessListGridKey).evaluate().isNotEmpty) {
      return 'grid';
    }

    return 'unknown';
  }

  Future<void> waitForBusinessListReady(
    WidgetTester tester, {
    Duration timeout = const Duration(seconds: 20),
  }) async {
    expect(find.text('Negocios'), findsAtLeastNWidgets(1));

    await pumpUntil(
      tester,
      () =>
          find.byKey(businessListGridKey).evaluate().isNotEmpty ||
          find.byKey(businessListErrorKey).evaluate().isNotEmpty ||
          find.byKey(businessListEmptyKey).evaluate().isNotEmpty,
      timeout: timeout,
      reason:
          'La lista de negocios no terminó de resolverse. Estado actual: ${describeBusinessListState()}',
    );

    expect(
      find.byKey(businessListErrorKey),
      findsNothing,
      reason: 'La pantalla de negocios quedó en error.',
    );
    expect(
      find.byKey(businessListEmptyKey),
      findsNothing,
      reason: 'La pantalla de negocios quedó vacía; revisa el seed de pruebas.',
    );

    await pumpUntil(
      tester,
      () => findBusinessCards().evaluate().isNotEmpty,
      timeout: timeout,
      reason: 'La grilla se mostró, pero no se renderizó ningún negocio.',
    );
  }

  Future<void> waitForBusinessDetailReady(
    WidgetTester tester, {
    Duration timeout = const Duration(seconds: 20),
  }) async {
    await pumpUntil(
      tester,
      () =>
          find.byKey(businessDetailContentKey).evaluate().isNotEmpty ||
          find.byKey(businessDetailErrorKey).evaluate().isNotEmpty,
      timeout: timeout,
      reason: 'El detalle del negocio no terminó de cargar.',
    );

    expect(
      find.byKey(businessDetailErrorKey),
      findsNothing,
      reason: 'El detalle del negocio terminó en error.',
    );

    await pumpUntil(
      tester,
      () => findReserveButtons().evaluate().isNotEmpty,
      timeout: timeout,
      reason: 'El negocio abrió, pero no mostró servicios reservables.',
    );
  }

  Future<void> ensureLoggedIn(WidgetTester tester) async {
    if (find.text('Iniciar Sesión').evaluate().isEmpty) {
      return;
    }

    await tester.enterText(
      find.widgetWithText(TextFormField, 'Email'),
      'test@example.com',
    );
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Contraseña'),
      'password123',
    );
    await tester.tap(find.widgetWithText(ElevatedButton, 'Iniciar Sesión'));

    await pumpUntil(
      tester,
      () =>
          find.text('Negocios').evaluate().isNotEmpty ||
          find.byKey(businessListGridKey).evaluate().isNotEmpty ||
          find.byKey(businessListLoadingKey).evaluate().isNotEmpty,
      timeout: const Duration(seconds: 20),
      reason: 'El login no navegó a la pantalla de negocios.',
    );
  }

  Future<void> startAppAndOpenBusinessList(WidgetTester tester) async {
    app.main();
    await tester.pumpAndSettle(const Duration(seconds: 2));
    await ensureLoggedIn(tester);
    await waitForBusinessListReady(tester);
  }

  Future<void> filterSeededBusiness(WidgetTester tester) async {
    final searchField = find.byKey(businessListSearchFieldKey);
    expect(
      searchField,
      findsOneWidget,
      reason: 'No se encontró el campo de búsqueda de negocios.',
    );

    await tester.enterText(searchField, 'Peluquer');
    await tester.pump(const Duration(milliseconds: 700));

    await waitForBusinessListReady(tester);
    await pumpUntil(
      tester,
      () => find.textContaining('Peluquer').evaluate().isNotEmpty,
      timeout: const Duration(seconds: 20),
      reason:
          'No apareció un negocio que coincida con "Peluquer" después del filtro.',
    );
  }

  Future<void> openSeededBusiness(WidgetTester tester) async {
    await filterSeededBusiness(tester);

    final businessName = find.textContaining('Peluquer');
    expect(
      businessName,
      findsAtLeastNWidgets(1),
      reason: 'No se encontró el negocio seed esperado en la lista.',
    );

    await tester.ensureVisible(businessName.first);
    await tester.tap(businessName.first);
    await tester.pump();
    await waitForBusinessDetailReady(tester);
  }

  group('Booking Flow E2E Tests', () {
    testWidgets('Debe navegar a business list después de login', (tester) async {
      await startAppAndOpenBusinessList(tester);

      expect(findBusinessCards(), findsAtLeastNWidgets(1));
    });

    testWidgets('Debe filtrar negocios por búsqueda', (tester) async {
      await startAppAndOpenBusinessList(tester);
      await filterSeededBusiness(tester);

      expect(find.textContaining('Peluquer'), findsAtLeastNWidgets(1));
    });

    testWidgets('Debe mostrar servicios al entrar a un negocio', (tester) async {
      await startAppAndOpenBusinessList(tester);
      await openSeededBusiness(tester);

      expect(find.text('Servicios Disponibles'), findsOneWidget);
      expect(findReserveButtons(), findsAtLeastNWidgets(1));
    });

    testWidgets('Debe validar reserva sin slot seleccionado', (tester) async {
      await startAppAndOpenBusinessList(tester);
      await openSeededBusiness(tester);

      await tester.ensureVisible(findReserveButtons().first);
      await tester.tap(findReserveButtons().first);
      await tester.pump();

      await pumpUntil(
        tester,
        () =>
            find.text('Reservar Cita').evaluate().isNotEmpty &&
            find.byKey(bookingConfirmButtonKey).evaluate().isNotEmpty,
        timeout: const Duration(seconds: 20),
        reason: 'No se abrió correctamente la pantalla de reserva.',
      );

      final confirmButton = find.byKey(bookingConfirmButtonKey);
      await tester.ensureVisible(confirmButton);
      await tester.tap(confirmButton);
      await tester.pump();

      await pumpUntil(
        tester,
        () => find.text('Selecciona una fecha y hora').evaluate().isNotEmpty,
        timeout: const Duration(seconds: 5),
        reason: 'No se mostró el mensaje de validación al reservar sin slot.',
      );

      expect(find.text('Selecciona una fecha y hora'), findsOneWidget);
    });
  });
}
