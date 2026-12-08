import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../core/network/dio_client.dart';
import '../../core/storage/offline_queue_box.dart';
import '../../core/theme/app_theme.dart';
import 'models/exam_models.dart';
import 'widgets/math_rich_text.dart';
import 'widgets/question_widgets.dart';

class ExamRunnerScreen extends ConsumerStatefulWidget {
  const ExamRunnerScreen({super.key});

  @override
  ConsumerState<ExamRunnerScreen> createState() => _ExamRunnerScreenState();
}

class _ExamRunnerScreenState extends ConsumerState<ExamRunnerScreen>
    with WidgetsBindingObserver {
  List<ExamQuestion> _questions = [];
  final Map<int, Map<String, dynamic>> _answers = {};
  int _currentIndex = 0;
  bool _loading = true;
  bool _submitting = false;
  bool _isOnline = true;
  int _pendingSyncCount = 0;
  int _violationCount = 0;
  int _maxViolations = 3;
  String? _loadError;

  // Timer server-authoritative berbasis Stopwatch monotonik
  late int _initialRemainingSeconds;
  final Stopwatch _stopwatch = Stopwatch();
  Timer? _countdownTimer;
  int _remainingSeconds = 0;

  // Anti-Contek Grace Period 2.5 detik
  DateTime? _leftAppAt;
  Timer? _graceTimer;
  bool _graceExceeded = false;

  StreamSubscription<List<ConnectivityResult>>? _connectivitySub;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _initSessionAndLoad();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _countdownTimer?.cancel();
    _graceTimer?.cancel();
    _connectivitySub?.cancel();
    _stopwatch.stop();
    super.dispose();
  }

  Future<void> _initSessionAndLoad() async {
    final session = ref.read(activeExamSessionProvider);
    if (session == null) {
      if (mounted) context.go('/');
      return;
    }

    _violationCount = session.violationCount;
    _maxViolations = session.maxViolations;
    _initialRemainingSeconds = session.initialRemainingSeconds;
    _remainingSeconds = _initialRemainingSeconds;

    _connectivitySub = Connectivity().onConnectivityChanged.listen((results) {
      final online = results.any((r) => r != ConnectivityResult.none);
      if (mounted) {
        setState(() => _isOnline = online);
      }
      if (online) {
        _syncOfflineQueue();
      }
    });

    await _fetchQuestions(session);
  }

  Future<void> _fetchQuestions(ExamSessionData session) async {
    try {
      final client = ref.read(dioClientProvider);
      client.setBearerToken(session.accessToken);
      final data = await client.get('/exam/${session.attemptId}/questions');

      final rawList = (data['questions'] as List? ?? []);
      final parsedQuestions = rawList
          .whereType<Map>()
          .map((e) => ExamQuestion.fromJson(Map<String, dynamic>.from(e)))
          .toList();

      final savedList = (data['saved_answers'] as List? ?? []);
      for (final item in savedList) {
        if (item is Map && item['question_id'] != null && item['answer_json'] is Map) {
          _answers[(item['question_id'] as num).toInt()] =
              Map<String, dynamic>.from(item['answer_json'] as Map);
        }
      }

      // Pulihkan jawaban dari antrean offline lokal (jika ada)
      final queueBox = ref.read(offlineQueueBoxProvider);
      final queued = queueBox.getPendingForAttempt(session.attemptId);
      for (final q in queued) {
        if (q.answerJson != null) {
          _answers[q.questionId] = Map<String, dynamic>.from(q.answerJson!);
        }
      }
      _pendingSyncCount = queued.length;

      // Sinkronkan sisa waktu dari server_now terbaru
      if (data['expires_at'] != null && data['server_now'] != null) {
        final exp = DateTime.parse(data['expires_at'].toString());
        final srv = DateTime.parse(data['server_now'].toString());
        _initialRemainingSeconds = exp.difference(srv).inSeconds.clamp(0, 86400);
        _remainingSeconds = _initialRemainingSeconds;
      }

      _startCountdown();

      if (mounted) {
        setState(() {
          _questions = parsedQuestions;
          _loading = false;
        });
      }

      if (_pendingSyncCount > 0) {
        await _syncOfflineQueue();
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _loadError = e.toString();
          _loading = false;
        });
      }
    }
  }

  void _startCountdown() {
    _stopwatch.reset();
    _stopwatch.start();
    _countdownTimer?.cancel();
    _countdownTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      final elapsed = _stopwatch.elapsed.inSeconds;
      final next = (_initialRemainingSeconds - elapsed).clamp(0, 86400);
      if (mounted) {
        setState(() => _remainingSeconds = next);
      }
      if (next <= 0 && !_submitting) {
        _submitExam(autoByTimer: true);
      }
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (_submitting || _loading) return;

    if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      if (_leftAppAt == null) {
        _leftAppAt = DateTime.now();
        _graceExceeded = false;
        _graceTimer?.cancel();
        _graceTimer = Timer(const Duration(milliseconds: 2500), () {
          _graceExceeded = true;
        });
      }
    } else if (state == AppLifecycleState.resumed) {
      _graceTimer?.cancel();
      if (_leftAppAt != null) {
        final elapsedMs = DateTime.now().difference(_leftAppAt!).inMilliseconds;
        final shouldReport = _graceExceeded || elapsedMs >= 2500;
        _leftAppAt = null;
        _graceExceeded = false;
        if (shouldReport) {
          _reportViolation((elapsedMs / 1000).round().clamp(3, 3600));
        }
      }
    }
  }

  Future<void> _reportViolation(int durationSeconds) async {
    final session = ref.read(activeExamSessionProvider);
    if (session == null || _submitting) return;

    try {
      final client = ref.read(dioClientProvider);
      final res = await client.post(
        '/exam/${session.attemptId}/violations',
        data: {
          'violation_type': 'app_paused',
          'duration_seconds': durationSeconds,
        },
      );

      final vCount = (res['violation_count'] as num?)?.toInt() ?? (_violationCount + 1);
      final maxV = (res['max_violations'] as num?)?.toInt() ?? _maxViolations;
      final isForced = res['is_force_submitted'] == true;

      if (!mounted) return;
      setState(() {
        _violationCount = vCount;
        _maxViolations = maxV;
      });

      if (isForced) {
        _navigateToFinished(status: 'force_submitted');
        return;
      }

      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
          title: const Row(
            children: [
              Icon(Icons.warning_amber_rounded, color: AppColors.danger),
              SizedBox(width: 8),
              Text('Peringatan Anti-Contek'),
            ],
          ),
          content: Text(
            'Anda terdeteksi meninggalkan aplikasi ujian selama $durationSeconds detik.\n\n'
            'Pelanggaran: $vCount / $maxV.\n'
            'Jika mencapai batas maksimal, ujian akan otomatis dikumpulkan.',
          ),
          actions: [
            ElevatedButton(
              style: ElevatedButton.styleFrom(backgroundColor: AppColors.danger),
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('Kembali ke Ujian'),
            ),
          ],
        ),
      );
    } catch (_) {
      // Abaikan jika jaringan putus saat pelaporan
    }
  }

  Future<void> _saveAnswer(int questionId, Map<String, dynamic> answerJson) async {
    final session = ref.read(activeExamSessionProvider);
    if (session == null || _submitting) return;

    setState(() {
      _answers[questionId] = answerJson;
    });

    final queueBox = ref.read(offlineQueueBoxProvider);
    final queuedItem = QueuedAnswer(
      attemptId: session.attemptId,
      questionId: questionId,
      answerJson: answerJson,
      clientTimestamp: DateTime.now().toIso8601String(),
    );

    // 1. Selalu simpan ke Hive lokal terlebih dahulu (anti hilang!)
    await queueBox.enqueue(queuedItem);
    if (mounted) {
      setState(() => _pendingSyncCount = queueBox.countForAttempt(session.attemptId));
    }

    // 2. Coba kirim ke server Laravel
    try {
      final client = ref.read(dioClientProvider);
      await client.post(
        '/exam/${session.attemptId}/answers',
        data: queuedItem.toApiPayload(),
      );
      await queueBox.remove(session.attemptId, questionId);
      if (mounted) {
        setState(() {
          _isOnline = true;
          _pendingSyncCount = queueBox.countForAttempt(session.attemptId);
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _isOnline = false;
          _pendingSyncCount = queueBox.countForAttempt(session.attemptId);
        });
      }
    }
  }

  Future<void> _syncOfflineQueue() async {
    final session = ref.read(activeExamSessionProvider);
    if (session == null) return;

    final queueBox = ref.read(offlineQueueBoxProvider);
    final pending = queueBox.getPendingForAttempt(session.attemptId);
    if (pending.isEmpty) return;

    try {
      final client = ref.read(dioClientProvider);
      await client.post(
        '/exam/${session.attemptId}/answers',
        data: {
          'answers': pending.map((e) => e.toApiPayload()).toList(),
        },
      );
      await queueBox.clearAttempt(session.attemptId);
      if (mounted) {
        setState(() {
          _isOnline = true;
          _pendingSyncCount = 0;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() => _isOnline = false);
      }
    }
  }

  Future<void> _confirmAndSubmit() async {
    final answeredCount = _questions
        .where((q) => ExamQuestion.isAnswerFilled(q.questionType, _answers[q.id]))
        .length;
    final unanswered = _questions.length - answeredCount;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        title: const Text('Kumpulkan Jawaban?'),
        content: Text(
          unanswered > 0
              ? 'Anda telah menjawab $answeredCount dari ${_questions.length} soal ($unanswered belum dijawab). Yakin mengumpulkan sekarang?'
              : 'Seluruh ${_questions.length} soal sudah terjawab! Setelah dikumpulkan, jawaban tidak dapat diubah lagi.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Periksa Lagi'),
          ),
          ElevatedButton(
            key: const Key('btn-confirm-submit-mobile'),
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.success),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Ya, Kumpulkan'),
          ),
        ],
      ),
    );

    if (confirmed == true) {
      await _submitExam();
    }
  }

  Future<void> _submitExam({bool autoByTimer = false}) async {
    final session = ref.read(activeExamSessionProvider);
    if (session == null || _submitting) return;

    setState(() => _submitting = true);

    try {
      // Flush seluruh offline queue sebelum submit
      await _syncOfflineQueue();
      final client = ref.read(dioClientProvider);
      final res = await client.post('/exam/${session.attemptId}/submit');
      _navigateToFinished(
        status: res['status']?.toString() ??
            (autoByTimer ? 'force_submitted' : 'submitted'),
        submittedAt: res['submitted_at']?.toString(),
        answeredCount: (res['answered_count'] as num?)?.toInt(),
      );
    } catch (e) {
      if (mounted) {
        setState(() => _submitting = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal mengumpulkan ujian: $e')),
        );
      }
    }
  }

  void _navigateToFinished({
    required String status,
    String? submittedAt,
    int? answeredCount,
  }) {
    final session = ref.read(activeExamSessionProvider);
    if (session == null) return;

    final localAnswered = _questions
        .where((q) => ExamQuestion.isAnswerFilled(q.questionType, _answers[q.id]))
        .length;

    ref.read(examSummaryProvider.notifier).setSummary(
          ExamSummaryResult(
            attemptId: session.attemptId,
            status: status,
            submittedAt: submittedAt,
            answeredCount: answeredCount ?? localAnswered,
            totalQuestions: _questions.length,
            studentName: session.studentName,
            studentNisn: session.studentNisn,
            subjectName: session.subjectName,
          ),
        );

    if (mounted) {
      context.go('/finished');
    }
  }

  void _openQuestionGridSheet() {
    showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) {
        return Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Navigasi Nomor Soal',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: AppColors.navySidebar,
                ),
              ),
              const SizedBox(height: 14),
              GridView.builder(
                shrinkWrap: true,
                itemCount: _questions.length,
                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                  crossAxisCount: 5,
                  crossAxisSpacing: 8,
                  mainAxisSpacing: 8,
                  childAspectRatio: 1.1,
                ),
                itemBuilder: (_, idx) {
                  final q = _questions[idx];
                  final isCurrent = idx == _currentIndex;
                  final isAnswered =
                      ExamQuestion.isAnswerFilled(q.questionType, _answers[q.id]);

                  Color bg = const Color(0xFFE2E8F0);
                  Color fg = const Color(0xFF334155);
                  if (isCurrent) {
                    bg = AppColors.cerulean;
                    fg = Colors.white;
                  } else if (isAnswered) {
                    bg = AppColors.success;
                    fg = Colors.white;
                  }

                  return InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () {
                      setState(() => _currentIndex = idx);
                      Navigator.of(ctx).pop();
                    },
                    child: Container(
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: bg,
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        '${idx + 1}',
                        style: TextStyle(
                          fontWeight: FontWeight.bold,
                          color: fg,
                        ),
                      ),
                    ),
                  );
                },
              ),
              const SizedBox(height: 14),
              const Row(
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: [
                  _LegendChip(color: AppColors.cerulean, label: 'Dilihat'),
                  _LegendChip(color: AppColors.success, label: 'Dijawab'),
                  _LegendChip(color: Color(0xFFE2E8F0), label: 'Belum'),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  String _formatDuration(int totalSeconds) {
    final m = (totalSeconds ~/ 60).toString().padLeft(2, '0');
    final s = (totalSeconds % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(activeExamSessionProvider);
    if (session == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    final answeredCount = _questions
        .where((q) => ExamQuestion.isAnswerFilled(q.questionType, _answers[q.id]))
        .length;
    final progress =
        _questions.isEmpty ? 0.0 : answeredCount / _questions.length;

    return PopScope(
      canPop: false,
      child: Scaffold(
        body: SafeArea(
          child: Column(
            children: [
              // Sticky Blue Header
              Container(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 14),
                decoration: const BoxDecoration(gradient: AppTheme.heroGradient),
                child: Column(
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${session.subjectName} • ${session.className}',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 14,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                              Text(
                                '${session.studentName} (${session.studentNisn})',
                                style: const TextStyle(
                                  color: Colors.white70,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                        if ((session.description != null &&
                                session.description!.trim().isNotEmpty) ||
                            (session.instructions != null &&
                                session.instructions!.trim().isNotEmpty))
                          IconButton(
                            tooltip: 'Petunjuk Ujian',
                            icon: const Icon(Icons.info_outline,
                                color: Colors.white),
                            onPressed: () {
                              showDialog<void>(
                                context: context,
                                builder: (ctx) => AlertDialog(
                                  title: const Text('Petunjuk Ujian'),
                                  content: SingleChildScrollView(
                                    child: Column(
                                      mainAxisSize: MainAxisSize.min,
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        if (session.description != null &&
                                            session.description!
                                                .trim()
                                                .isNotEmpty) ...[
                                          Text(session.description!),
                                          const SizedBox(height: 12),
                                        ],
                                        if (session.instructions != null &&
                                            session.instructions!
                                                .trim()
                                                .isNotEmpty)
                                          Text(
                                            session.instructions!,
                                            style: const TextStyle(
                                                fontWeight: FontWeight.w500),
                                          ),
                                      ],
                                    ),
                                  ),
                                  actions: [
                                    TextButton(
                                      onPressed: () => Navigator.of(ctx).pop(),
                                      child: const Text('Tutup'),
                                    ),
                                  ],
                                ),
                              );
                            },
                          ),
                        Container(
                          key: const Key('mobile-timer-badge'),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.18),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: Colors.white30),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.timer_outlined,
                                  color: Colors.white, size: 16),
                              const SizedBox(width: 6),
                              Text(
                                _formatDuration(_remainingSeconds),
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                  fontFamily: 'monospace',
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: _isOnline && _pendingSyncCount == 0
                                ? AppColors.success
                                : AppColors.warning,
                            borderRadius: BorderRadius.circular(999),
                          ),
                          child: Text(
                            _isOnline && _pendingSyncCount == 0
                                ? 'Online'
                                : 'Offline - Disimpan Lokal ($_pendingSyncCount)',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(999),
                            child: LinearProgressIndicator(
                              value: progress,
                              minHeight: 7,
                              backgroundColor: Colors.white24,
                              valueColor: const AlwaysStoppedAnimation<Color>(
                                  Color(0xFF4ADE80)),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          '$answeredCount/${_questions.length}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),

              // Body Soal
              Expanded(
                child: _loading
                    ? const Center(child: CircularProgressIndicator())
                    : _loadError != null
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Text(_loadError!, textAlign: TextAlign.center),
                            ),
                          )
                        : _questions.isEmpty
                            ? const Center(child: Text('Tidak ada soal aktif.'))
                            : _buildQuestionBody(_questions[_currentIndex]),
              ),

              // Bottom Navigation Bar
              if (!_loading && _questions.isNotEmpty)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    border: Border(top: BorderSide(color: AppColors.borderLight)),
                  ),
                  child: Row(
                    children: [
                      OutlinedButton(
                        key: const Key('btn-prev-mobile'),
                        onPressed: _currentIndex > 0
                            ? () => setState(() => _currentIndex--)
                            : null,
                        child: const Text('Sebelumnya'),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          key: const Key('btn-grid-mobile'),
                          onPressed: _openQuestionGridSheet,
                          icon: const Icon(Icons.grid_view_rounded, size: 18),
                          label: Text('${_currentIndex + 1}/${_questions.length}'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      ElevatedButton(
                        key: const Key('btn-next-or-submit-mobile'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _currentIndex == _questions.length - 1
                              ? AppColors.success
                              : AppColors.cerulean,
                        ),
                        onPressed: _submitting
                            ? null
                            : () {
                                if (_currentIndex < _questions.length - 1) {
                                  setState(() => _currentIndex++);
                                } else {
                                  _confirmAndSubmit();
                                }
                              },
                        child: Text(
                          _currentIndex == _questions.length - 1
                              ? 'Kumpulkan'
                              : 'Selanjutnya',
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

  Widget _buildQuestionBody(ExamQuestion q) {
    final ans = _answers[q.id];
    final isAnswered = ExamQuestion.isAnswerFilled(q.questionType, ans);

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Wrap(
                    spacing: 6,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: AppColors.navySidebar,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'SOAL ${_currentIndex + 1} / ${_questions.length}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          '${q.typeLabel} • ${q.points.toStringAsFixed(0)} Poin',
                          style: const TextStyle(
                            color: AppColors.cerulean,
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: isAnswered
                          ? const Color(0xFFDCFCE7)
                          : const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      isAnswered ? 'Sudah dijawab' : 'Belum dijawab',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: isAnswered
                            ? const Color(0xFF15803D)
                            : AppColors.neutralMuted,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              MathHtmlText(rawText: q.questionText),
              const SizedBox(height: 20),
              if (q.questionType == 'pg')
                PgQuestionWidget(
                  question: q,
                  selectedId: ans?['selected']?.toString(),
                  onSelected: (val) => _saveAnswer(q.id, {'selected': val}),
                )
              else if (q.questionType == 'benar_salah')
                BenarSalahWidget(
                  question: q,
                  selectedId: ans?['selected']?.toString(),
                  onSelected: (val) => _saveAnswer(q.id, {'selected': val}),
                )
              else if (q.questionType == 'pg_kompleks')
                PgKompleksWidget(
                  question: q,
                  selectedIds: (ans?['selected'] as List? ?? [])
                      .map((e) => e.toString())
                      .toList(),
                  onChanged: (list) => _saveAnswer(q.id, {'selected': list}),
                )
              else if (q.questionType == 'menjodohkan')
                MenjodohkanWidget(
                  question: q,
                  pairs: ans?['pairs'] is Map
                      ? Map<String, String>.from(
                          (ans!['pairs'] as Map).map(
                            (k, v) => MapEntry(k.toString(), v.toString()),
                          ),
                        )
                      : const {},
                  onChanged: (pairs) => _saveAnswer(q.id, {'pairs': pairs}),
                )
              else if (q.questionType == 'essay')
                EssayWidget(
                  questionId: q.id,
                  initialText: ans?['text']?.toString() ?? '',
                  onDebouncedChanged: (txt) => _saveAnswer(q.id, {'text': txt}),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _LegendChip extends StatelessWidget {
  final Color color;
  final String label;

  const _LegendChip({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 12,
          height: 12,
          decoration: BoxDecoration(
            color: color,
            borderRadius: BorderRadius.circular(4),
          ),
        ),
        const SizedBox(width: 6),
        Text(label, style: const TextStyle(fontSize: 12)),
      ],
    );
  }
}
