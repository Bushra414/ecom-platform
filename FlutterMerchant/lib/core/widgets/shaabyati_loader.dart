import 'package:flutter/material.dart';

/// Custom 3-dot rotating loader matching the Shaabyati design system.
class ShaabyatiLoader extends StatefulWidget {
  final double size;
  final Color color;

  const ShaabyatiLoader({
    super.key,
    this.size = 1.0,
    this.color = const Color(0xFFFEA619),
  });

  @override
  State<ShaabyatiLoader> createState() => _ShaabyatiLoaderState();
}

class _ShaabyatiLoaderState extends State<ShaabyatiLoader>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 1),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.size;
    final dotSize = 12.0 * s;
    final reduceMotion = MediaQuery.disableAnimationsOf(context);
    if (reduceMotion && _controller.isAnimating) {
      _controller.stop();
    } else if (!reduceMotion && !_controller.isAnimating) {
      _controller.repeat();
    }
    final isAr = Localizations.maybeLocaleOf(context)?.languageCode == 'ar';

    return Semantics(
      label: isAr ? 'جاري التحميل' : 'Loading',
      child: RotationTransition(
        turns: _controller,
        child: SizedBox(
          width: 48.0 * s,
          height: 48.0 * s,
          child: Stack(
            children: [
              Positioned(
                left: 6.0 * s,
                top: 10.0 * s,
                child: _Dot(size: dotSize, color: widget.color),
              ),
              Positioned(
                left: 31.0 * s,
                top: 12.0 * s,
                child: _Dot(size: dotSize, color: widget.color),
              ),
              Positioned(
                left: 16.0 * s,
                top: 32.0 * s,
                child: _Dot(size: dotSize, color: widget.color),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Dot extends StatelessWidget {
  final double size;
  final Color color;

  const _Dot({required this.size, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: color,
        shape: BoxShape.circle,
      ),
    );
  }
}
