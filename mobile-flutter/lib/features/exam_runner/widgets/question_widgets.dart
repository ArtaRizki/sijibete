import 'dart:async';
import 'package:flutter/material.dart';
import '../../../core/theme/app_theme.dart';
import '../models/exam_models.dart';
import 'math_rich_text.dart';

class PgQuestionWidget extends StatelessWidget {
  final ExamQuestion question;
  final String? selectedId;
  final ValueChanged<String> onSelected;

  const PgQuestionWidget({
    super.key,
    required this.question,
    required this.selectedId,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: question.options.map((opt) {
        final isSelected = selectedId == opt.id;
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: InkWell(
            key: Key('pg-opt-${opt.id}'),
            borderRadius: BorderRadius.circular(14),
            onTap: () => onSelected(opt.id),
            child: Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: isSelected ? const Color(0xFFEFF6FF) : Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: isSelected ? AppColors.cerulean : AppColors.borderLight,
                  width: isSelected ? 2 : 1.2,
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 28,
                    height: 28,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: isSelected
                          ? AppColors.cerulean
                          : const Color(0xFFF1F5F9),
                      shape: BoxShape.circle,
                    ),
                    child: Text(
                      opt.id,
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                        color: isSelected ? Colors.white : AppColors.navySidebar,
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        MathHtmlText(rawText: opt.text),
                        if (opt.imageUrl != null && opt.imageUrl!.isNotEmpty) ...[
                          const SizedBox(height: 8),
                          ClipRRect(
                            borderRadius: BorderRadius.circular(10),
                            child: Image.network(
                              opt.imageUrl!,
                              height: 120,
                              fit: BoxFit.contain,
                              errorBuilder: (_, _, _) => const SizedBox.shrink(),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      }).toList(),
    );
  }
}

class BenarSalahWidget extends StatelessWidget {
  final ExamQuestion question;
  final String? selectedId;
  final ValueChanged<String> onSelected;

  const BenarSalahWidget({
    super.key,
    required this.question,
    required this.selectedId,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) {
    return PgQuestionWidget(
      question: question,
      selectedId: selectedId,
      onSelected: onSelected,
    );
  }
}

class PgKompleksWidget extends StatelessWidget {
  final ExamQuestion question;
  final List<String> selectedIds;
  final ValueChanged<List<String>> onChanged;

  const PgKompleksWidget({
    super.key,
    required this.question,
    required this.selectedIds,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Padding(
          padding: EdgeInsets.only(bottom: 10),
          child: Text(
            'Pilih lebih dari satu jawaban yang menurut Anda benar:',
            style: TextStyle(
              fontSize: 12.5,
              color: AppColors.neutralMuted,
              fontWeight: FontWeight.w600,
            ),
          ),
        ),
        ...question.options.map((opt) {
          final isChecked = selectedIds.contains(opt.id);
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: InkWell(
              key: Key('pgk-opt-${opt.id}'),
              borderRadius: BorderRadius.circular(14),
              onTap: () {
                final updated = List<String>.from(selectedIds);
                if (isChecked) {
                  updated.remove(opt.id);
                } else {
                  updated.add(opt.id);
                }
                onChanged(updated);
              },
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: isChecked ? const Color(0xFFEFF6FF) : Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isChecked ? AppColors.cerulean : AppColors.borderLight,
                    width: isChecked ? 2 : 1.2,
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      isChecked
                          ? Icons.check_box_rounded
                          : Icons.check_box_outline_blank_rounded,
                      color: isChecked ? AppColors.cerulean : AppColors.neutralMuted,
                    ),
                    const SizedBox(width: 10),
                    Text(
                      '${opt.id}. ',
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        color: AppColors.navySidebar,
                      ),
                    ),
                    Expanded(child: MathHtmlText(rawText: opt.text)),
                  ],
                ),
              ),
            ),
          );
        }),
      ],
    );
  }
}

/// Widget Menjodohkan Interaktif menggunakan CustomPainter (Tap-to-Connect Bezier Curves).
class MenjodohkanWidget extends StatefulWidget {
  final ExamQuestion question;
  final Map<String, String> pairs;
  final ValueChanged<Map<String, String>> onChanged;

  const MenjodohkanWidget({
    super.key,
    required this.question,
    required this.pairs,
    required this.onChanged,
  });

  @override
  State<MenjodohkanWidget> createState() => _MenjodohkanWidgetState();
}

class _MenjodohkanWidgetState extends State<MenjodohkanWidget> {
  final GlobalKey _stageKey = GlobalKey();
  final Map<String, GlobalKey> _leftKeys = {};
  final Map<String, GlobalKey> _rightKeys = {};
  String? _activeLeftId;

  @override
  void initState() {
    super.initState();
    _syncKeys();
  }

  @override
  void didUpdateWidget(covariant MenjodohkanWidget oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.question.id != widget.question.id) {
      _activeLeftId = null;
      _syncKeys();
    }
  }

  void _syncKeys() {
    for (final item in widget.question.leftItems) {
      _leftKeys.putIfAbsent(item.id, () => GlobalKey());
    }
    for (final item in widget.question.rightItems) {
      _rightKeys.putIfAbsent(item.id, () => GlobalKey());
    }
  }

  List<_LineSegment> _computeLineSegments() {
    final stageBox = _stageKey.currentContext?.findRenderObject() as RenderBox?;
    if (stageBox == null || !stageBox.hasSize) return const [];

    const palette = [
      AppColors.cerulean,
      AppColors.success,
      AppColors.warning,
      Color(0xFFEC4899),
      Color(0xFF8B5CF6),
      Color(0xFF06B6D4),
    ];

    final segments = <_LineSegment>[];
    var colorIndex = 0;

    widget.pairs.forEach((leftId, rightId) {
      final leftBox =
          _leftKeys[leftId]?.currentContext?.findRenderObject() as RenderBox?;
      final rightBox =
          _rightKeys[rightId]?.currentContext?.findRenderObject() as RenderBox?;
      if (leftBox != null &&
          rightBox != null &&
          leftBox.hasSize &&
          rightBox.hasSize) {
        final leftGlobal = leftBox.localToGlobal(
          Offset(leftBox.size.width, leftBox.size.height / 2),
        );
        final rightGlobal = rightBox.localToGlobal(
          Offset(0, rightBox.size.height / 2),
        );
        segments.add(
          _LineSegment(
            start: stageBox.globalToLocal(leftGlobal),
            end: stageBox.globalToLocal(rightGlobal),
            color: palette[colorIndex % palette.length],
          ),
        );
        colorIndex++;
      }
    });

    return segments;
  }

  @override
  Widget build(BuildContext context) {
    final usedRightIds = widget.pairs.values.toSet();

    // Jadwalkan repaint garis setelah layout selesai
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        // Trigger subtle painter refresh when keys settle
      }
    });

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Padding(
          padding: EdgeInsets.only(bottom: 10),
          child: Text(
            'Tap item di Kolom Kiri lalu tap pasangannya di Kolom Kanan. Tap item kiri yang sudah terhubung untuk memutus garis.',
            style: TextStyle(fontSize: 12.5, color: AppColors.neutralMuted),
          ),
        ),
        LayoutBuilder(
          builder: (context, constraints) {
            final segments = _computeLineSegments();
            return Stack(
              key: _stageKey,
              children: [
                Positioned.fill(
                  child: IgnorePointer(
                    child: CustomPaint(
                      painter: _MatchingBezierPainter(segments: segments),
                    ),
                  ),
                ),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Kolom Kiri
                    Expanded(
                      child: Column(
                        children: widget.question.leftItems.map((left) {
                          final connectedRight = widget.pairs[left.id];
                          final isSelected = _activeLeftId == left.id;
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 12),
                            child: InkWell(
                              key: Key('match-left-${left.id}'),
                              borderRadius: BorderRadius.circular(12),
                              onTap: () {
                                if (connectedRight != null) {
                                  final updated = Map<String, String>.from(widget.pairs);
                                  updated.remove(left.id);
                                  setState(() => _activeLeftId = null);
                                  widget.onChanged(updated);
                                } else {
                                  setState(() {
                                    _activeLeftId =
                                        _activeLeftId == left.id ? null : left.id;
                                  });
                                }
                              },
                              child: Container(
                                key: _leftKeys[left.id],
                                width: double.infinity,
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: isSelected
                                      ? const Color(0xFFEFF6FF)
                                      : connectedRight != null
                                          ? const Color(0xFFECFDF5)
                                          : Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: isSelected
                                        ? AppColors.cerulean
                                        : connectedRight != null
                                            ? AppColors.success
                                            : AppColors.borderLight,
                                    width: (isSelected || connectedRight != null) ? 2 : 1.2,
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      left.id,
                                      style: const TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold,
                                        color: AppColors.navySidebar,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    MathHtmlText(
                                      rawText: left.text,
                                      textStyle: const TextStyle(fontSize: 13),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                    const SizedBox(width: 44),
                    // Kolom Kanan
                    Expanded(
                      child: Column(
                        children: widget.question.rightItems.map((right) {
                          final isUsed = usedRightIds.contains(right.id);
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 12),
                            child: InkWell(
                              key: Key('match-right-${right.id}'),
                              borderRadius: BorderRadius.circular(12),
                              onTap: () {
                                if (_activeLeftId == null || isUsed) return;
                                final updated = Map<String, String>.from(widget.pairs);
                                updated[_activeLeftId!] = right.id;
                                setState(() => _activeLeftId = null);
                                widget.onChanged(updated);
                              },
                              child: Container(
                                key: _rightKeys[right.id],
                                width: double.infinity,
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: isUsed
                                      ? const Color(0xFFECFDF5)
                                      : _activeLeftId != null
                                          ? const Color(0xFFF8FAFC)
                                          : Colors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: isUsed
                                        ? AppColors.success
                                        : _activeLeftId != null
                                            ? AppColors.ceruleanLight
                                            : AppColors.borderLight,
                                    width: isUsed ? 2 : 1.2,
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      right.id,
                                      style: const TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold,
                                        color: AppColors.cerulean,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    MathHtmlText(
                                      rawText: right.text,
                                      textStyle: const TextStyle(fontSize: 13),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                  ],
                ),
              ],
            );
          },
        ),
      ],
    );
  }
}

class _LineSegment {
  final Offset start;
  final Offset end;
  final Color color;

  const _LineSegment({
    required this.start,
    required this.end,
    required this.color,
  });
}

class _MatchingBezierPainter extends CustomPainter {
  final List<_LineSegment> segments;

  const _MatchingBezierPainter({required this.segments});

  @override
  void paint(Canvas canvas, Size size) {
    for (final seg in segments) {
      final paint = Paint()
        ..color = seg.color
        ..strokeWidth = 3.0
        ..style = PaintingStyle.stroke
        ..strokeCap = StrokeCap.round;

      final midX = (seg.start.dx + seg.end.dx) / 2;
      final path = Path()
        ..moveTo(seg.start.dx, seg.start.dy)
        ..cubicTo(midX, seg.start.dy, midX, seg.end.dy, seg.end.dx, seg.end.dy);
      canvas.drawPath(path, paint);

      final dotPaint = Paint()..color = seg.color;
      canvas.drawCircle(seg.start, 4.5, dotPaint);
      canvas.drawCircle(seg.end, 4.5, dotPaint);
    }
  }

  @override
  bool shouldRepaint(covariant _MatchingBezierPainter oldDelegate) => true;
}

class EssayWidget extends StatefulWidget {
  final int questionId;
  final String initialText;
  final ValueChanged<String> onDebouncedChanged;

  const EssayWidget({
    super.key,
    required this.questionId,
    required this.initialText,
    required this.onDebouncedChanged,
  });

  @override
  State<EssayWidget> createState() => _EssayWidgetState();
}

class _EssayWidgetState extends State<EssayWidget> {
  late final TextEditingController _controller;
  Timer? _debounce;

  @override
  void initState() {
    super.initState();
    _controller = TextEditingController(text: widget.initialText);
  }

  @override
  void didUpdateWidget(covariant EssayWidget oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.questionId != widget.questionId) {
      _debounce?.cancel();
      _controller.text = widget.initialText;
    }
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      key: const Key('input-essay-mobile'),
      controller: _controller,
      maxLines: 6,
      minLines: 5,
      onChanged: (val) {
        _debounce?.cancel();
        _debounce = Timer(const Duration(milliseconds: 1500), () {
          widget.onDebouncedChanged(val);
        });
      },
      decoration: const InputDecoration(
        hintText: 'Tulis jawaban uraian Anda di sini (otomatis tersimpan dalam 1,5 detik)...',
        alignLabelWithHint: true,
      ),
    );
  }
}
