import 'package:flutter/material.dart';

class InlineLoader extends StatelessWidget {
  const InlineLoader({
    super.key,
    required this.color,
    this.size = 16,
    this.strokeWidth = 2,
  });

  final Color color;
  final double size;
  final double strokeWidth;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: CircularProgressIndicator(
        strokeWidth: strokeWidth,
        color: color,
      ),
    );
  }
}
