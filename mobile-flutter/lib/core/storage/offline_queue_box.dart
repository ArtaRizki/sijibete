import 'dart:convert';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_ce/hive.dart';

class QueuedAnswer {
  final int attemptId;
  final int questionId;
  final Map<String, dynamic>? answerJson;
  final String clientTimestamp;

  const QueuedAnswer({
    required this.attemptId,
    required this.questionId,
    required this.answerJson,
    required this.clientTimestamp,
  });

  String get storageKey => '${attemptId}_$questionId';

  Map<String, dynamic> toApiPayload() => {
        'question_id': questionId,
        'answer_json': answerJson,
        'client_timestamp': clientTimestamp,
      };

  Map<String, dynamic> toJson() => {
        'attempt_id': attemptId,
        'question_id': questionId,
        'answer_json': answerJson,
        'client_timestamp': clientTimestamp,
      };

  factory QueuedAnswer.fromJson(Map<String, dynamic> map) {
    return QueuedAnswer(
      attemptId: (map['attempt_id'] as num).toInt(),
      questionId: (map['question_id'] as num).toInt(),
      answerJson: map['answer_json'] is Map
          ? Map<String, dynamic>.from(map['answer_json'] as Map)
          : null,
      clientTimestamp: map['client_timestamp']?.toString() ?? DateTime.now().toIso8601String(),
    );
  }
}

class OfflineQueueBox {
  static const String boxName = 'cbt_offline_answers_queue';
  Box<String>? _box;

  Future<void> open([String? customBoxName]) async {
    final name = customBoxName ?? boxName;
    if (Hive.isBoxOpen(name)) {
      _box = Hive.box<String>(name);
    } else {
      _box = await Hive.openBox<String>(name);
    }
  }

  Box<String> get _activeBox {
    final b = _box;
    if (b == null || !b.isOpen) {
      throw StateError('OfflineQueueBox belum dibuka. Panggil open() terlebih dahulu.');
    }
    return b;
  }

  Future<void> enqueue(QueuedAnswer item) async {
    await _activeBox.put(item.storageKey, jsonEncode(item.toJson()));
  }

  Future<void> remove(int attemptId, int questionId) async {
    await _activeBox.delete('${attemptId}_$questionId');
  }

  List<QueuedAnswer> getPendingForAttempt(int attemptId) {
    final result = <QueuedAnswer>[];
    for (final raw in _activeBox.values) {
      try {
        final decoded = jsonDecode(raw);
        if (decoded is Map<String, dynamic>) {
          final item = QueuedAnswer.fromJson(decoded);
          if (item.attemptId == attemptId) {
            result.add(item);
          }
        }
      } catch (_) {
        // Abaikan entri korup
      }
    }
    return result;
  }

  int countForAttempt(int attemptId) => getPendingForAttempt(attemptId).length;

  Future<void> clearAttempt(int attemptId) async {
    final keysToDelete = <dynamic>[];
    for (final key in _activeBox.keys) {
      if (key.toString().startsWith('${attemptId}_')) {
        keysToDelete.add(key);
      }
    }
    await _activeBox.deleteAll(keysToDelete);
  }
}

final offlineQueueBoxProvider = Provider<OfflineQueueBox>((ref) {
  throw UnimplementedError('OfflineQueueBox harus di-override di main.dart');
});
