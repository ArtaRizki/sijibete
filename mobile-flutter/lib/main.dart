import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:hive_ce_flutter/hive_ce_flutter.dart';
import 'core/storage/offline_queue_box.dart';
import 'core/theme/app_theme.dart';
import 'features/auth_exam/exam_login_screen.dart';
import 'features/exam_runner/exam_finished_screen.dart';
import 'features/exam_runner/exam_runner_screen.dart';
import 'features/server_setup/server_setup_screen.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await Hive.initFlutter();

  final offlineQueue = OfflineQueueBox();
  await offlineQueue.open();

  runApp(
    ProviderScope(
      overrides: [
        offlineQueueBoxProvider.overrideWithValue(offlineQueue),
      ],
      child: const CbtSekolahMobileApp(),
    ),
  );
}

final _router = GoRouter(
  initialLocation: '/',
  routes: [
    GoRoute(
      path: '/',
      builder: (context, state) => const ExamLoginScreen(),
    ),
    GoRoute(
      path: '/server-setup',
      builder: (context, state) => const ServerSetupScreen(),
    ),
    GoRoute(
      path: '/exam',
      builder: (context, state) => const ExamRunnerScreen(),
    ),
    GoRoute(
      path: '/finished',
      builder: (context, state) => const ExamFinishedScreen(),
    ),
  ],
);

class CbtSekolahMobileApp extends StatelessWidget {
  const CbtSekolahMobileApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp.router(
      title: 'CBT Sekolah',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      routerConfig: _router,
    );
  }
}
