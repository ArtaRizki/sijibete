import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:hive_ce/hive.dart';
import 'package:cbt_sekolah_mobile/core/config/server_config.dart';
import 'package:cbt_sekolah_mobile/core/storage/offline_queue_box.dart';
import 'package:cbt_sekolah_mobile/features/exam_runner/models/exam_models.dart';
import 'package:cbt_sekolah_mobile/features/exam_runner/widgets/question_widgets.dart';

void main() {
  group('ServerConfig URL Normalization', () {
    test('normalizes host URLs cleanly', () {
      expect(
        ServerConfig.normalizeHostUrl('192.168.1.10:8000/'),
        'http://192.168.1.10:8000',
      );
      expect(
        ServerConfig.normalizeHostUrl('http://10.0.2.2:8000/api/v1/'),
        'http://10.0.2.2:8000',
      );
      expect(
        ServerConfig.toApiBaseUrl('http://10.0.2.2:8000'),
        'http://10.0.2.2:8000/api/v1',
      );
    });
  });

  group('ExamQuestion Parsing (5 Tipe Soal)', () {
    test('parses pg, pg_kompleks, benar_salah, menjodohkan, and essay accurately', () {
      final rawQuestions = [
        {
          'id': 1,
          'number': 1,
          'question_type': 'pg',
          'question_text': r'<p>Nilai $\frac{1}{2} \times 8$ adalah...</p>',
          'points': 10,
          'options_json': [
            {'id': 'A', 'text': '2', 'image_url': null},
            {'id': 'B', 'text': '4', 'image_url': 'http://10.0.2.2:8000/storage/questions/a.webp'},
          ],
        },
        {
          'id': 2,
          'number': 2,
          'question_type': 'pg_kompleks',
          'question_text': '<p>Pilih bilangan prima</p>',
          'points': 10,
          'options_json': [
            {'id': 'A', 'text': '2', 'image_url': null},
            {'id': 'B', 'text': '9', 'image_url': null},
            {'id': 'C', 'text': '13', 'image_url': null},
          ],
        },
        {
          'id': 3,
          'number': 3,
          'question_type': 'benar_salah',
          'question_text': '<p>Segitiga bersudut 180 derajat.</p>',
          'points': 5,
          'options_json': [
            {'id': 'A', 'text': 'Benar', 'image_url': null},
            {'id': 'B', 'text': 'Salah', 'image_url': null},
          ],
        },
        {
          'id': 4,
          'number': 4,
          'question_type': 'menjodohkan',
          'question_text': '<p>Pasangkan satuan SI</p>',
          'points': 15,
          'options_json': {
            'left': [
              {'id': 'L1', 'text': 'Gaya', 'image_url': null},
              {'id': 'L2', 'text': 'Energi', 'image_url': null},
            ],
            'right': [
              {'id': 'R1', 'text': 'Joule', 'image_url': null},
              {'id': 'R2', 'text': 'Newton', 'image_url': null},
            ],
          },
        },
        {
          'id': 5,
          'number': 5,
          'question_type': 'essay',
          'question_text': '<p>Jelaskan hukum Newton II.</p>',
          'points': 15,
          'options_json': null,
        },
      ];

      final parsed = rawQuestions.map(ExamQuestion.fromJson).toList();
      expect(parsed.length, 5);
      expect(parsed[0].questionType, 'pg');
      expect(parsed[0].options.length, 2);
      expect(parsed[0].options[1].imageUrl, contains('10.0.2.2:8000'));
      expect(parsed[1].questionType, 'pg_kompleks');
      expect(parsed[1].options.length, 3);
      expect(parsed[2].questionType, 'benar_salah');
      expect(parsed[3].questionType, 'menjodohkan');
      expect(parsed[3].leftItems.length, 2);
      expect(parsed[3].rightItems.length, 2);
      expect(parsed[4].questionType, 'essay');
      expect(parsed[4].options, isEmpty);

      // Validasi isAnswerFilled (positif & negatif)
      expect(ExamQuestion.isAnswerFilled('pg', {'selected': 'A'}), isTrue);
      expect(ExamQuestion.isAnswerFilled('pg', {'selected': ''}), isFalse);
      expect(ExamQuestion.isAnswerFilled('pg_kompleks', {'selected': ['A', 'C']}), isTrue);
      expect(ExamQuestion.isAnswerFilled('pg_kompleks', {'selected': []}), isFalse);
      expect(ExamQuestion.isAnswerFilled('menjodohkan', {'pairs': {'L1': 'R2'}}), isTrue);
      expect(ExamQuestion.isAnswerFilled('menjodohkan', {'pairs': {}}), isFalse);
      expect(ExamQuestion.isAnswerFilled('essay', {'text': 'Jawaban'}), isTrue);
      expect(ExamQuestion.isAnswerFilled('essay', {'text': '   '}), isFalse);
    });
  });

  group('Hive CE OfflineQueueBox', () {
    late Directory tempDir;
    late OfflineQueueBox queueBox;

    setUp(() async {
      tempDir = await Directory.systemTemp.createTemp('cbt_hive_test_');
      Hive.init(tempDir.path);
      queueBox = OfflineQueueBox();
      await queueBox.open('test_offline_queue');
    });

    tearDown(() async {
      await Hive.close();
      if (await tempDir.exists()) {
        await tempDir.delete(recursive: true);
      }
    });

    test('enqueues, overwrites same question, isolates attempts, and clears cleanly', () async {
      await queueBox.enqueue(
        const QueuedAnswer(
          attemptId: 10,
          questionId: 101,
          answerJson: {'selected': 'A'},
          clientTimestamp: '2026-12-02T10:00:00Z',
        ),
      );
      await queueBox.enqueue(
        const QueuedAnswer(
          attemptId: 10,
          questionId: 101,
          answerJson: {'selected': 'B'}, // overwrite jawaban terbaru
          clientTimestamp: '2026-12-02T10:00:05Z',
        ),
      );
      await queueBox.enqueue(
        const QueuedAnswer(
          attemptId: 10,
          questionId: 102,
          answerJson: {'pairs': {'L1': 'R2'}},
          clientTimestamp: '2026-12-02T10:00:10Z',
        ),
      );
      await queueBox.enqueue(
        const QueuedAnswer(
          attemptId: 99,
          questionId: 201,
          answerJson: {'text': 'Attempt lain'},
          clientTimestamp: '2026-12-02T10:00:12Z',
        ),
      );

      expect(queueBox.countForAttempt(10), 2);
      expect(queueBox.countForAttempt(99), 1);

      final pending10 = queueBox.getPendingForAttempt(10);
      final q101 = pending10.firstWhere((e) => e.questionId == 101);
      expect(q101.answerJson?['selected'], 'B');

      await queueBox.remove(10, 101);
      expect(queueBox.countForAttempt(10), 1);

      await queueBox.clearAttempt(10);
      expect(queueBox.countForAttempt(10), 0);
      expect(queueBox.countForAttempt(99), 1);
    });
  });

  group('MenjodohkanWidget Tap-to-Connect Interaction', () {
    testWidgets('connects left to right, blocks duplicate right, and disconnects on re-tap',
        (tester) async {
      const q = ExamQuestion(
        id: 4,
        number: 4,
        questionType: 'menjodohkan',
        questionText: 'Pasangkan',
        points: 15,
        leftItems: [
          QuestionOption(id: 'L1', text: 'Gaya'),
          QuestionOption(id: 'L2', text: 'Energi'),
        ],
        rightItems: [
          QuestionOption(id: 'R1', text: 'Joule'),
          QuestionOption(id: 'R2', text: 'Newton'),
        ],
      );

      var pairs = <String, String>{};

      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: StatefulBuilder(
              builder: (context, setState) {
                return MenjodohkanWidget(
                  question: q,
                  pairs: pairs,
                  onChanged: (next) => setState(() => pairs = next),
                );
              },
            ),
          ),
        ),
      );

      // Tap L1 -> Tap R2 => terhubung
      await tester.tap(find.byKey(const Key('match-left-L1')));
      await tester.pump();
      await tester.tap(find.byKey(const Key('match-right-R2')));
      await tester.pump();
      expect(pairs, {'L1': 'R2'});

      // Tap L2 -> Tap R2 (sudah dipakai!) => harus ditolak!
      await tester.tap(find.byKey(const Key('match-left-L2')));
      await tester.pump();
      await tester.tap(find.byKey(const Key('match-right-R2')));
      await tester.pump();
      expect(pairs, {'L1': 'R2'});

      // Tap L1 lagi => memutus pasangan L1!
      await tester.tap(find.byKey(const Key('match-left-L1')));
      await tester.pump();
      expect(pairs, isEmpty);
    });
  });
}
