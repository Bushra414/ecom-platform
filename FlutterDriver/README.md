# shaabyati_driver (`FlutterDriver/`)

Shaabyati Driver (Captain) Mobile Application built with Flutter, Riverpod, GoRouter, Dio, Geolocator, and `url_launcher`.

## Highlights

- Phone OTP auth, 3-step onboarding & vehicle registration (handles `onboarding_required` dashboard state), and bilingual AR/EN 5-tab shell (`Home`, `Active`, `Trips`, `Wallet`, `Profile`) with double-back-to-exit.
- Online/Paused/Offline availability toggle with automatic live GPS location sync (`POST /api/v1/driver/location`).
- Multi-merchant pickup support: drivers can **tap any pending pickup stop** to choose where to start, launch **Google Maps driving directions** per stop or for the full ordered waypoint route, and see human-readable backend validation errors.
- 6-digit merchant pickup code verification (in any order), 6-digit customer handover OTP, Earnings, `HND-*` COD cash handoffs, `RCP-*` receipt viewer, and holding-limit / discrepancy alerts.

## Local Development

```bash
cd FlutterDriver
flutter pub get
flutter analyze --no-pub
flutter test --no-pub -j 1
flutter run --dart-define=API_URL=http://127.0.0.1:8000/api/v1
```

See [../docs/DELIVERY.md](../docs/DELIVERY.md) for the full dispatch and finance flow.
