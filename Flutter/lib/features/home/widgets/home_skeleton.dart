import 'package:flutter/material.dart';
import 'package:shimmer/shimmer.dart';
import '../../../core/theme/app_colors.dart';

class HomeSkeleton extends StatelessWidget {
  const HomeSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final baseColor = isDark ? AppColors.cardDark : const Color(0xFFE2E8F0);
    final highlightColor =
        isDark ? AppColors.borderDark : const Color(0xFFF8FAFC);

    return Shimmer.fromColors(
      enabled: !MediaQuery.disableAnimationsOf(context),
      baseColor: baseColor,
      highlightColor: highlightColor,
      child: SingleChildScrollView(
        physics: const NeverScrollableScrollPhysics(),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Search bar skeleton
            _Box(height: 46, radius: 14),
            const SizedBox(height: 16),
            // Hero banner skeleton
            _Box(height: 148, radius: 16),
            const SizedBox(height: 24),
            // Commercial districts header + cards
            _Box(width: 180, height: 18, radius: 6),
            const SizedBox(height: 12),
            SizedBox(
              height: 168,
              child: Row(
                children: [
                  Expanded(child: _Box(height: 168, radius: 16)),
                  const SizedBox(width: 12),
                  SizedBox(width: 80, child: _Box(height: 168, radius: 16)),
                ],
              ),
            ),
            const SizedBox(height: 24),
            // Categories 4x2 grid skeleton
            _Box(width: 140, height: 18, radius: 6),
            const SizedBox(height: 12),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: List.generate(
                4,
                (_) => Column(
                  children: [
                    _Box(width: 56, height: 56, radius: 14),
                    const SizedBox(height: 6),
                    _Box(width: 48, height: 10, radius: 4),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),
            // Product grid skeleton
            _Box(width: 160, height: 18, radius: 6),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(child: _Box(height: 220, radius: 14)),
                const SizedBox(width: 12),
                Expanded(child: _Box(height: 220, radius: 14)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Box extends StatelessWidget {
  final double? width;
  final double height;
  final double radius;

  const _Box({this.width, required this.height, required this.radius});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: width ?? double.infinity,
      height: height,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(radius),
      ),
    );
  }
}
