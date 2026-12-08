import 'package:flutter/material.dart';

/// Custom 3-dot rotating loader matching the Shaabyati CSS loader spec
/// (`48x48` base size, `1s` linear rotation, `#FF0000` dots).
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

/// Shows [ShaabyatiLoader] briefly in between screen route transitions
/// on mobile without blocking navigation or test settling.
class ShaabyatiPageTransitionsBuilder extends PageTransitionsBuilder {
  const ShaabyatiPageTransitionsBuilder();

  @override
  Widget buildTransitions<T>(
    PageRoute<T> route,
    BuildContext context,
    Animation<double> animation,
    Animation<double> secondaryAnimation,
    Widget child,
  ) {
    return Stack(
      fit: StackFit.expand,
      children: [
        FadeTransition(
          opacity: CurvedAnimation(parent: animation, curve: Curves.easeOut),
          child: child,
        ),
        Positioned.fill(
          child: AnimatedBuilder(
            animation: animation,
            builder: (context, _) {
              final isTransitioning =
                  animation.status == AnimationStatus.forward ||
                  animation.status == AnimationStatus.reverse;
              final v = animation.value;
              if (!isTransitioning || v <= 0.02 || v >= 0.9) {
                return const SizedBox.shrink();
              }
              final overlayOpacity =
                  (1.0 - ((v - 0.35).abs() / 0.55)).clamp(0.0, 1.0);
              return IgnorePointer(
                child: Opacity(
                  opacity: overlayOpacity,
                  child: ColoredBox(
                    color: Theme.of(context)
                        .scaffoldBackgroundColor
                        .withValues(alpha: 0.72),
                    child: const SafeArea(
                      child: Center(
                        child: ShaabyatiLoader(),
                      ),
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}
