import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../core/theme/app_theme.dart';
import 'models/exam_models.dart';

class ExamFinishedScreen extends ConsumerWidget {
  const ExamFinishedScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final summary = ref.watch(examSummaryProvider);
    final isForced = summary?.status == 'force_submitted';

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Card(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      gradient: isForced
                          ? const LinearGradient(
                              colors: [Color(0xFFB91C1C), Color(0xFFEF4444)],
                            )
                          : AppTheme.heroGradient,
                      borderRadius: const BorderRadius.vertical(
                        top: Radius.circular(16),
                      ),
                    ),
                    child: Column(
                      children: [
                        Icon(
                          isForced
                              ? Icons.gpp_maybe_rounded
                              : Icons.check_circle_outline_rounded,
                          size: 56,
                          color: Colors.white,
                        ),
                        const SizedBox(height: 12),
                        Text(
                          isForced
                              ? 'Ujian Dikumpulkan Otomatis'
                              : 'Ujian Berhasil Dikumpulkan',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      children: [
                        _SummaryRow(
                          label: 'Peserta',
                          value:
                              '${summary?.studentName ?? '-'} (${summary?.studentNisn ?? '-'})',
                        ),
                        _SummaryRow(
                          label: 'Mata Pelajaran',
                          value: summary?.subjectName ?? '-',
                        ),
                        _SummaryRow(
                          label: 'Soal Terjawab',
                          value:
                              '${summary?.answeredCount ?? 0} / ${summary?.totalQuestions ?? 0} soal',
                        ),
                        _SummaryRow(
                          label: 'Status',
                          value: isForced ? 'Paksa Selesai' : 'Selesai',
                        ),
                        const SizedBox(height: 20),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton(
                            onPressed: () {
                              ref
                                  .read(activeExamSessionProvider.notifier)
                                  .setSession(null);
                              context.go('/');
                            },
                            child: const Text('Kembali ke Halaman Masuk'),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _SummaryRow extends StatelessWidget {
  final String label;
  final String value;

  const _SummaryRow({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: AppColors.neutralMuted)),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                color: AppColors.navySidebar,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
