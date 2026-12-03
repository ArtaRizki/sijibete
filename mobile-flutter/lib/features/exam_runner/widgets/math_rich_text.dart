import 'package:flutter/material.dart';
import 'package:flutter_math_fork/flutter_math.dart';

/// Merender teks soal/opsi yang mengandung HTML ringan, gambar <img>, serta rumus LaTeX ($...$ / $$...$$).
class MathHtmlText extends StatelessWidget {
  final String rawText;
  final TextStyle? textStyle;

  const MathHtmlText({
    super.key,
    required this.rawText,
    this.textStyle,
  });

  static final RegExp _imgRegex =
      RegExp(r'<img[^>]+src="([^"]+)"[^>]*>', caseSensitive: false);
  static final RegExp _tagRegex = RegExp(r'<[^>]+>');
  static final RegExp _mathRegex = RegExp(r'\$\$([^$]+)\$\$|\$([^$]+)\$');

  @override
  Widget build(BuildContext context) {
    final baseStyle = textStyle ??
        const TextStyle(
          fontSize: 15,
          color: Color(0xFF1E293B),
          height: 1.5,
        );

    final imageUrls = _imgRegex
        .allMatches(rawText)
        .map((m) => m.group(1))
        .whereType<String>()
        .toList();

    final cleanText = rawText
        .replaceAll(_imgRegex, '')
        .replaceAll(RegExp(r'</p>\s*<p>', caseSensitive: false), '\n')
        .replaceAll(RegExp(r'<br\s*/?>', caseSensitive: false), '\n')
        .replaceAll(_tagRegex, '')
        .replaceAll('&nbsp;', ' ')
        .replaceAll('&amp;', '&')
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .trim();

    final spans = _buildInlineSpans(cleanText, baseStyle);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        if (cleanText.isNotEmpty)
          Text.rich(
            TextSpan(children: spans, style: baseStyle),
          ),
        for (final url in imageUrls) ...[
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: Image.network(
              url,
              height: 170,
              fit: BoxFit.contain,
              errorBuilder: (_, _, _) => Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: const Color(0xFFF1F5F9),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Text(
                  'Gambar tidak dapat dimuat',
                  style: TextStyle(fontSize: 12, color: Colors.black54),
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }

  List<InlineSpan> _buildInlineSpans(String text, TextStyle baseStyle) {
    final spans = <InlineSpan>[];
    var currentIndex = 0;

    for (final match in _mathRegex.allMatches(text)) {
      if (match.start > currentIndex) {
        spans.add(TextSpan(text: text.substring(currentIndex, match.start)));
      }
      final formula = (match.group(1) ?? match.group(2) ?? '').trim();
      if (formula.isNotEmpty) {
        spans.add(
          WidgetSpan(
            alignment: PlaceholderAlignment.middle,
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 2),
              child: Math.tex(
                formula,
                textStyle: baseStyle.copyWith(fontSize: (baseStyle.fontSize ?? 15) + 1),
                onErrorFallback: (_) => Text(
                  formula,
                  style: baseStyle.copyWith(fontWeight: FontWeight.w600),
                ),
              ),
            ),
          ),
        );
      }
      currentIndex = match.end;
    }

    if (currentIndex < text.length) {
      spans.add(TextSpan(text: text.substring(currentIndex)));
    }

    return spans;
  }
}
