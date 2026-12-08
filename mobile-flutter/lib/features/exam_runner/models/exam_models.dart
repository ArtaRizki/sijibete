import 'package:flutter_riverpod/flutter_riverpod.dart';

class QuestionOption {
  final String id;
  final String text;
  final String? imageUrl;

  const QuestionOption({
    required this.id,
    required this.text,
    this.imageUrl,
  });

  factory QuestionOption.fromJson(Map<String, dynamic> json) {
    return QuestionOption(
      id: json['id']?.toString() ?? '',
      text: json['text']?.toString() ?? '',
      imageUrl: json['image_url']?.toString(),
    );
  }
}

class ExamQuestion {
  final int id;
  final int number;
  final String questionType; // pg, pg_kompleks, benar_salah, menjodohkan, essay
  final String questionText;
  final double points;
  final List<QuestionOption> options;
  final List<QuestionOption> leftItems;
  final List<QuestionOption> rightItems;

  const ExamQuestion({
    required this.id,
    required this.number,
    required this.questionType,
    required this.questionText,
    required this.points,
    this.options = const [],
    this.leftItems = const [],
    this.rightItems = const [],
  });

  String get typeLabel {
    switch (questionType) {
      case 'pg':
        return 'Pilihan Ganda';
      case 'pg_kompleks':
        return 'PG Kompleks';
      case 'benar_salah':
        return 'Benar / Salah';
      case 'menjodohkan':
        return 'Menjodohkan';
      case 'essay':
        return 'Essay / Uraian';
      default:
        return questionType;
    }
  }

  factory ExamQuestion.fromJson(Map<String, dynamic> json) {
    final type = json['question_type']?.toString() ?? 'pg';
    final rawOptions = json['options_json'];

    var parsedOptions = <QuestionOption>[];
    var parsedLeft = <QuestionOption>[];
    var parsedRight = <QuestionOption>[];

    if (type == 'menjodohkan' && rawOptions is Map) {
      final leftList = rawOptions['left'];
      final rightList = rawOptions['right'];
      if (leftList is List) {
        parsedLeft = leftList
            .whereType<Map>()
            .map((e) => QuestionOption.fromJson(Map<String, dynamic>.from(e)))
            .toList();
      }
      if (rightList is List) {
        parsedRight = rightList
            .whereType<Map>()
            .map((e) => QuestionOption.fromJson(Map<String, dynamic>.from(e)))
            .toList();
      }
    } else if (rawOptions is List) {
      parsedOptions = rawOptions
          .whereType<Map>()
          .map((e) => QuestionOption.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }

    return ExamQuestion(
      id: (json['id'] as num).toInt(),
      number: (json['number'] as num?)?.toInt() ?? 1,
      questionType: type,
      questionText: json['question_text']?.toString() ?? '',
      points: (json['points'] as num?)?.toDouble() ?? 0.0,
      options: parsedOptions,
      leftItems: parsedLeft,
      rightItems: parsedRight,
    );
  }

  static bool isAnswerFilled(String type, Map<String, dynamic>? ans) {
    if (ans == null) return false;
    if (type == 'pg' || type == 'benar_salah') {
      final s = ans['selected']?.toString() ?? '';
      return s.isNotEmpty;
    }
    if (type == 'pg_kompleks') {
      final list = ans['selected'];
      return list is List && list.isNotEmpty;
    }
    if (type == 'menjodohkan') {
      final pairs = ans['pairs'];
      return pairs is Map && pairs.isNotEmpty;
    }
    if (type == 'essay') {
      final text = ans['text']?.toString() ?? '';
      return text.trim().isNotEmpty;
    }
    return false;
  }
}

class ExamSessionData {
  final String accessToken;
  final int attemptId;
  final String status;
  final DateTime expiresAt;
  final DateTime serverNow;
  final int violationCount;
  final int maxViolations;
  final String studentName;
  final String studentNisn;
  final String subjectName;
  final String className;
  final int durationMinutes;
  final String token;
  final String? description;
  final String? instructions;

  const ExamSessionData({
    required this.accessToken,
    required this.attemptId,
    required this.status,
    required this.expiresAt,
    required this.serverNow,
    required this.violationCount,
    required this.maxViolations,
    required this.studentName,
    required this.studentNisn,
    required this.subjectName,
    required this.className,
    required this.durationMinutes,
    required this.token,
    this.description,
    this.instructions,
  });

  int get initialRemainingSeconds {
    final diff = expiresAt.difference(serverNow).inSeconds;
    return diff > 0 ? diff : 0;
  }

  factory ExamSessionData.fromJoinResponse(Map<String, dynamic> json) {
    final attempt = Map<String, dynamic>.from(json['attempt'] as Map);
    final student = Map<String, dynamic>.from(json['student'] as Map);
    final schedule = Map<String, dynamic>.from(json['schedule'] as Map);

    return ExamSessionData(
      accessToken: json['access_token']?.toString() ?? '',
      attemptId: (attempt['id'] as num).toInt(),
      status: attempt['status']?.toString() ?? 'in_progress',
      expiresAt: DateTime.parse(attempt['expires_at'].toString()),
      serverNow: DateTime.parse(attempt['server_now'].toString()),
      violationCount: (attempt['violation_count'] as num?)?.toInt() ?? 0,
      maxViolations: (attempt['max_violations'] as num?)?.toInt() ?? 3,
      studentName: student['name']?.toString() ?? '-',
      studentNisn: student['nisn']?.toString() ?? '-',
      subjectName: schedule['subject']?.toString() ?? '-',
      className: schedule['class_name']?.toString() ?? '-',
      durationMinutes: (schedule['duration_minutes'] as num?)?.toInt() ?? 0,
      token: schedule['token']?.toString() ?? '',
      description: schedule['description']?.toString(),
      instructions: schedule['instructions']?.toString(),
    );
  }
}

class ExamSummaryResult {
  final int attemptId;
  final String status;
  final String? submittedAt;
  final int answeredCount;
  final int totalQuestions;
  final String studentName;
  final String studentNisn;
  final String subjectName;

  const ExamSummaryResult({
    required this.attemptId,
    required this.status,
    required this.submittedAt,
    required this.answeredCount,
    required this.totalQuestions,
    required this.studentName,
    required this.studentNisn,
    required this.subjectName,
  });
}

class ActiveExamSessionNotifier extends Notifier<ExamSessionData?> {
  @override
  ExamSessionData? build() => null;

  void setSession(ExamSessionData? session) {
    state = session;
  }
}

class ExamSummaryNotifier extends Notifier<ExamSummaryResult?> {
  @override
  ExamSummaryResult? build() => null;

  void setSummary(ExamSummaryResult? summary) {
    state = summary;
  }
}

final activeExamSessionProvider =
    NotifierProvider<ActiveExamSessionNotifier, ExamSessionData?>(
  ActiveExamSessionNotifier.new,
);

final examSummaryProvider =
    NotifierProvider<ExamSummaryNotifier, ExamSummaryResult?>(
  ExamSummaryNotifier.new,
);
