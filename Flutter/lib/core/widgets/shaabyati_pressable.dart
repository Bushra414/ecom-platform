import 'package:flutter/material.dart';

import '../theme/shaabyati_tokens.dart';

/// Branded interactive wrapper replacing default Material ink splashes with a
/// subtle scale/sink press, keyboard focus ring, and accessibility semantics.
class ShaabyatiPressable extends StatefulWidget {
  const ShaabyatiPressable({
    super.key,
    required this.child,
    this.onPressed,
    this.enabled = true,
    this.semanticLabel,
    this.selected,
    this.toggled,
    this.excludeChildSemantics = false,
    this.pressScale = 0.975,
    this.pressSink = 0.0,
    this.borderRadius,
    this.minTouchTarget = false,
  });

  final Widget child;
  final VoidCallback? onPressed;
  final bool enabled;
  final String? semanticLabel;
  final bool? selected;
  final bool? toggled;
  final bool excludeChildSemantics;
  final double pressScale;
  final double pressSink;
  final BorderRadius? borderRadius;
  final bool minTouchTarget;

  @override
  State<ShaabyatiPressable> createState() => _ShaabyatiPressableState();
}

class _ShaabyatiPressableState extends State<ShaabyatiPressable> {
  bool _pressed = false;
  bool _focused = false;

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final interactive = widget.enabled && widget.onPressed != null;
    final reduceMotion = MediaQuery.disableAnimationsOf(context);
    final duration = reduceMotion ? Duration.zero : tokens.durationPress;
    final isPressed = _pressed && interactive;

    Widget content = AnimatedContainer(
      duration: duration,
      curve: Curves.easeOutCubic,
      transformAlignment: Alignment.center,
      transform: Matrix4.identity()
        ..translateByDouble(0.0, isPressed ? widget.pressSink : 0.0, 0.0, 1.0)
        ..scaleByDouble(
          isPressed ? widget.pressScale : 1.0,
          isPressed ? widget.pressScale : 1.0,
          1.0,
          1.0,
        ),
      decoration: _focused && interactive
          ? BoxDecoration(
              borderRadius: widget.borderRadius ??
                  BorderRadius.circular(tokens.radiusMd),
              border: Border.all(color: tokens.focusRing, width: 2),
            )
          : null,
      child: widget.child,
    );

    if (!interactive) {
      content = Opacity(opacity: tokens.disabledOpacity, child: content);
    }

    if (widget.minTouchTarget) {
      content = ConstrainedBox(
        constraints: const BoxConstraints(
          minWidth: kMinInteractiveDimension,
          minHeight: kMinInteractiveDimension,
        ),
        child: content,
      );
    }

    if (widget.semanticLabel != null ||
        widget.selected != null ||
        widget.toggled != null) {
      content = Semantics(
        button: true,
        enabled: interactive,
        selected: widget.selected,
        toggled: widget.toggled,
        label: widget.semanticLabel,
        excludeSemantics: widget.excludeChildSemantics,
        child: content,
      );
    }

    return FocusableActionDetector(
      enabled: interactive,
      mouseCursor:
          interactive ? SystemMouseCursors.click : SystemMouseCursors.basic,
      onShowFocusHighlight: (focused) {
        if (mounted && _focused != focused) {
          setState(() => _focused = focused);
        }
      },
      actions: <Type, Action<Intent>>{
        ActivateIntent: CallbackAction<ActivateIntent>(
          onInvoke: (_) {
            if (interactive) {
              widget.onPressed?.call();
            }
            return null;
          },
        ),
      },
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTapDown: interactive ? (_) => setState(() => _pressed = true) : null,
        onTapUp: interactive ? (_) => setState(() => _pressed = false) : null,
        onTapCancel: interactive ? () => setState(() => _pressed = false) : null,
        onTap: interactive ? widget.onPressed : null,
        child: content,
      ),
    );
  }
}
