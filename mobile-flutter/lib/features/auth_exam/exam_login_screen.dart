import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../core/config/server_config.dart';
import '../../core/network/dio_client.dart';
import '../../core/theme/app_theme.dart';
import '../exam_runner/models/exam_models.dart';

class ExamLoginScreen extends ConsumerStatefulWidget {
  const ExamLoginScreen({super.key});

  @override
  ConsumerState<ExamLoginScreen> createState() => _ExamLoginScreenState();
}

class _ExamLoginScreenState extends ConsumerState<ExamLoginScreen> {
  final _nisnController = TextEditingController();
  final _tokenController = TextEditingController();
  bool _loading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _nisnController.dispose();
    _tokenController.dispose();
    super.dispose();
  }

  Future<void> _joinExam() async {
    final nisn = _nisnController.text.trim();
    final token = _tokenController.text.trim().toUpperCase();

    if (nisn.isEmpty) {
      setState(() => _errorMessage = 'Nomor Absen peserta wajib diisi.');
      return;
    }
    if (token.length != 6) {
      setState(() => _errorMessage = 'Token ujian harus tepat 6 karakter.');
      return;
    }

    setState(() {
      _loading = true;
      _errorMessage = null;
    });

    try {
      final fingerprint = await ServerConfig.getOrCreateDeviceFingerprint();
      final client = ref.read(dioClientProvider);
      client.setHostUrl(ref.read(serverHostUrlProvider));

      final res = await client.post(
        '/exam/join',
        data: {
          'nisn': nisn,
          'token': token,
          'device_fingerprint': fingerprint,
        },
      );

      final session = ExamSessionData.fromJoinResponse(res);
      client.setBearerToken(session.accessToken);
      ref.read(activeExamSessionProvider.notifier).setSession(session);

      if (!mounted) return;
      context.go('/exam');
    } catch (e) {
      if (!mounted) return;
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final hostUrl = ref.watch(serverHostUrlProvider);

    return Scaffold(
      body: SafeArea(
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              // Header Biru CBT Sekolah + Ikon Gear
              Container(
                padding: const EdgeInsets.fromLTRB(20, 20, 16, 28),
                decoration: const BoxDecoration(
                  gradient: AppTheme.heroGradient,
                  borderRadius: BorderRadius.vertical(
                    bottom: Radius.circular(28),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            Container(
                              width: 42,
                              height: 42,
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.2),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: const Icon(
                                Icons.school_rounded,
                                color: Colors.white,
                              ),
                            ),
                            const SizedBox(width: 12),
                            const Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'CBT SEKOLAH',
                                  style: TextStyle(
                                    color: Colors.white70,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    letterSpacing: 1.2,
                                  ),
                                ),
                                Text(
                                  'Aplikasi Ujian Murid',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 17,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                        IconButton(
                          key: const Key('btn-open-server-setup'),
                          tooltip: 'Pengaturan Server',
                          onPressed: () => context.push('/server-setup'),
                          style: IconButton.styleFrom(
                            backgroundColor: Colors.white.withValues(alpha: 0.16),
                            foregroundColor: Colors.white,
                          ),
                          icon: const Icon(Icons.settings_outlined),
                        ),
                      ],
                    ),
                    const SizedBox(height: 18),
                    const Text(
                      'Masuk Ujian (Murid)',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 24,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Server aktif: $hostUrl',
                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                    ),
                  ],
                ),
              ),

              Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Form Nomor Absen & Token
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (_errorMessage != null) ...[
                              Container(
                                key: const Key('login-error-box'),
                                width: double.infinity,
                                padding: const EdgeInsets.all(12),
                                margin: const EdgeInsets.only(bottom: 16),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFFEF2F2),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: AppColors.danger),
                                ),
                                child: Text(
                                  _errorMessage!,
                                  style: const TextStyle(
                                    color: Color(0xFF991B1B),
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            ],
                            const Text(
                              'Nomor Absen Peserta *',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navySidebar,
                              ),
                            ),
                            const SizedBox(height: 6),
                            TextField(
                              key: const Key('input-nisn'),
                              controller: _nisnController,
                              keyboardType: TextInputType.number,
                              decoration: const InputDecoration(
                                hintText: 'Contoh: 12121212',
                                prefixIcon: Icon(Icons.badge_outlined),
                              ),
                            ),
                            const SizedBox(height: 16),
                            const Text(
                              'Token Ujian (6 Karakter) *',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navySidebar,
                              ),
                            ),
                            const SizedBox(height: 6),
                            TextField(
                              key: const Key('input-token'),
                              controller: _tokenController,
                              textCapitalization: TextCapitalization.characters,
                              maxLength: 6,
                              style: const TextStyle(
                                letterSpacing: 4,
                                fontWeight: FontWeight.bold,
                                color: AppColors.navySidebar,
                              ),
                              decoration: const InputDecoration(
                                hintText: 'CBT26X',
                                counterText: '',
                                prefixIcon: Icon(Icons.key_outlined),
                              ),
                            ),
                            const SizedBox(height: 20),
                            SizedBox(
                              width: double.infinity,
                              child: ElevatedButton.icon(
                                key: const Key('btn-mulai-ujian'),
                                onPressed: _loading ? null : _joinExam,
                                icon: _loading
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Icon(Icons.play_arrow_rounded),
                                label: Text(
                                  _loading ? 'Memproses...' : 'Mulai Ujian',
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Panduan Singkat
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(18),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: const [
                            Row(
                              children: [
                                Icon(Icons.info_outline,
                                    color: AppColors.cerulean, size: 20),
                                SizedBox(width: 8),
                                Text(
                                  'Panduan Singkat Ujian CBT',
                                  style: TextStyle(
                                    fontWeight: FontWeight.bold,
                                    color: AppColors.navySidebar,
                                    fontSize: 14,
                                  ),
                                ),
                              ],
                            ),
                            SizedBox(height: 12),
                            _RuleItem(
                              number: '1',
                              text:
                                  'Sisa waktu dikendalikan langsung oleh server dan tidak dapat dimanipulasi dari jam HP.',
                            ),
                            _RuleItem(
                              number: '2',
                              text:
                                  'Jawaban disimpan otomatis ke penyimpanan lokal (Offline Queue) jika Wi-Fi terputus dan disinkronkan saat koneksi kembali.',
                            ),
                            _RuleItem(
                              number: '3',
                              text:
                                  'Dilarang berpindah aplikasi (> 2,5 detik) atau mengambil screenshot. Pelanggaran ke-3 otomatis mengumpulkan ujian.',
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RuleItem extends StatelessWidget {
  final String number;
  final String text;

  const _RuleItem({required this.number, required this.text});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          CircleAvatar(
            radius: 11,
            backgroundColor: const Color(0xFFEFF6FF),
            child: Text(
              number,
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: AppColors.cerulean,
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              text,
              style: const TextStyle(
                fontSize: 12.5,
                color: Color(0xFF475569),
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
