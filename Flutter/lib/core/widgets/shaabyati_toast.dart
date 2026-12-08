import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/shaabyati_tokens.dart';

enum ShaabyatiToastType {
  success,
  error,
  info,
}

/// Branded, animated, accessible toast overlay replacing stock Material
/// [SnackBar]s on Shaabyati surfaces.
class ShaabyatiToast {
  ShaabyatiToast._();

  static _ToastEntryHandle? _current;

  /// Shows a branded animated toast at the top/bottom of the root [Overlay].
  ///
  /// Any currently visible toast is immediately replaced so rapid user actions
  /// never queue stale notifications.
  static void show(
    BuildContext context, {
    required String message,
    ShaabyatiToastType type = ShaabyatiToastType.success,
    Duration duration = const Duration(seconds: 3),
    String? title,
  }) {
    final OverlayState? overlay = Overlay.maybeOf(context, rootOverlay: true);
    if (overlay == null) {
      return;
    }

    dismiss();

    final ShaabyatiTokens tokens = context.tokens;
    final bool disableAnimations = MediaQuery.disableAnimationsOf(context);
    final bool accessibleNavigation = MediaQuery.accessibleNavigationOf(context);
    final Duration effectiveDuration = accessibleNavigation &&
            duration < const Duration(seconds: 6)
        ? const Duration(seconds: 6)
        : duration;

    if (type == ShaabyatiToastType.error) {
      HapticFeedback.mediumImpact();
    } else {
      HapticFeedback.lightImpact();
    }

    late final _ToastEntryHandle handle;
    final OverlayEntry entry = OverlayEntry(
      builder: (BuildContext overlayContext) {
        return _ShaabyatiToastOverlay(
          handle: handle,
          tokens: tokens,
          message: message,
          title: title,
          type: type,
          duration: effectiveDuration,
          disableAnimations: disableAnimations,
        );
      },
    );

    handle = _ToastEntryHandle(entry: entry);
    _current = handle;
    overlay.insert(entry);
  }

  /// Dismisses the active toast if one is mounted.
  static void dismiss() {
    final _ToastEntryHandle? existing = _current;
    _current = null;
    existing?.removeImmediately();
  }
}

class _ToastEntryHandle {
  _ToastEntryHandle({required this.entry});

  final OverlayEntry entry;
  bool _removed = false;

  void removeImmediately() {
    if (_removed) {
      return;
    }
    _removed = true;
    if (entry.mounted) {
      entry.remove();
    }
    if (identical(ShaabyatiToast._current, this)) {
      ShaabyatiToast._current = null;
    }
  }
}

class _ShaabyatiToastOverlay extends StatefulWidget {
  const _ShaabyatiToastOverlay({
    required this.handle,
    required this.tokens,
    required this.message,
    required this.type,
    required this.duration,
    required this.disableAnimations,
    this.title,
  });

  final _ToastEntryHandle handle;
  final ShaabyatiTokens tokens;
  final String message;
  final String? title;
  final ShaabyatiToastType type;
  final Duration duration;
  final bool disableAnimations;

  @override
  State<_ShaabyatiToastOverlay> createState() => _ShaabyatiToastOverlayState();
}

class _ShaabyatiToastOverlayState extends State<_ShaabyatiToastOverlay>
    with TickerProviderStateMixin {
  late final AnimationController _entranceController;
  late final AnimationController _progressController;
  late final Animation<double> _fadeAnimation;
  late final Animation<Offset> _slideAnimation;
  late final Animation<double> _badgeScaleAnimation;

  Timer? _dismissTimer;
  bool _isDismissing = false;

  @override
  void initState() {
    super.initState();

    final Duration entranceDuration = widget.disableAnimations
        ? Duration.zero
        : const Duration(milliseconds: 340);

    _entranceController = AnimationController(
      vsync: this,
      duration: entranceDuration,
      reverseDuration: widget.disableAnimations
          ? Duration.zero
          : widget.tokens.durationStandard,
    );

    _fadeAnimation = CurvedAnimation(
      parent: _entranceController,
      curve: Curves.easeOutCubic,
      reverseCurve: Curves.easeInCubic,
    );

    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, 0.35),
      end: Offset.zero,
    ).animate(
      CurvedAnimation(
        parent: _entranceController,
        curve: Curves.easeOutCubic,
        reverseCurve: Curves.easeInCubic,
      ),
    );

    _badgeScaleAnimation = TweenSequence<double>(<TweenSequenceItem<double>>[
      TweenSequenceItem<double>(
        tween: Tween<double>(begin: 0.4, end: 1.14)
            .chain(CurveTween(curve: Curves.easeOutBack)),
        weight: 65,
      ),
      TweenSequenceItem<double>(
        tween: Tween<double>(begin: 1.14, end: 1.0)
            .chain(CurveTween(curve: Curves.easeOut)),
        weight: 35,
      ),
    ]).animate(_entranceController);

    _progressController = AnimationController(
      vsync: this,
      duration: widget.duration,
    );

    if (widget.disableAnimations) {
      _entranceController.value = 1.0;
    } else {
      _entranceController.forward();
    }

    _progressController.forward(from: 0.0);
    _dismissTimer = Timer(widget.duration, _dismissAnimated);
  }

  @override
  void dispose() {
    _dismissTimer?.cancel();
    _entranceController.dispose();
    _progressController.dispose();
    super.dispose();
  }

  Future<void> _dismissAnimated() async {
    if (_isDismissing || !mounted) {
      return;
    }
    _isDismissing = true;
    _dismissTimer?.cancel();

    if (!widget.disableAnimations) {
      await _entranceController.reverse();
    }
    if (mounted) {
      widget.handle.removeImmediately();
    }
  }

  Color _accentColor() {
    switch (widget.type) {
      case ShaabyatiToastType.success:
        return widget.tokens.statusSuccess;
      case ShaabyatiToastType.error:
        return widget.tokens.statusError;
      case ShaabyatiToastType.info:
        return widget.tokens.brandAccent;
    }
  }

  IconData _iconData() {
    switch (widget.type) {
      case ShaabyatiToastType.success:
        return Icons.check_rounded;
      case ShaabyatiToastType.error:
        return Icons.error_outline_rounded;
      case ShaabyatiToastType.info:
        return Icons.info_outline_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final ShaabyatiTokens tokens = widget.tokens;
    final Color accent = _accentColor();
    final double bottomInset = MediaQuery.viewInsetsOf(context).bottom;

    return Positioned(
      left: tokens.space16,
      right: tokens.space16,
      bottom: bottomInset + tokens.space16,
      child: SafeArea(
        top: false,
        child: Semantics(
          liveRegion: true,
          container: true,
          label: widget.title != null
              ? '${widget.title}: ${widget.message}'
              : widget.message,
          child: SlideTransition(
            position: _slideAnimation,
            child: FadeTransition(
              opacity: _fadeAnimation,
              child: GestureDetector(
                onVerticalDragEnd: (DragEndDetails details) {
                  if ((details.primaryVelocity ?? 0) > 120) {
                    _dismissAnimated();
                  }
                },
                child: Material(
                  color: Colors.transparent,
                  child: Container(
                    key: const ValueKey<String>('shaabyati-toast'),
                    clipBehavior: Clip.antiAlias,
                    decoration: BoxDecoration(
                      color: tokens.surfaceElevated,
                      borderRadius: BorderRadius.circular(tokens.radiusLg),
                      border: Border.all(
                        color: accent.withValues(alpha: 0.42),
                        width: 1.2,
                      ),
                      boxShadow: <BoxShadow>[
                        BoxShadow(
                          color: accent.withValues(alpha: 0.16),
                          blurRadius: 22,
                          spreadRadius: 1,
                          offset: const Offset(0, 8),
                        ),
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.28),
                          blurRadius: 16,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: <Widget>[
                        Padding(
                          padding: EdgeInsets.fromLTRB(
                            tokens.space12,
                            tokens.space12,
                            tokens.space8,
                            tokens.space12,
                          ),
                          child: Row(
                            children: <Widget>[
                              ScaleTransition(
                                scale: widget.disableAnimations
                                    ? const AlwaysStoppedAnimation<double>(1.0)
                                    : _badgeScaleAnimation,
                                child: Container(
                                  width: 36,
                                  height: 36,
                                  decoration: BoxDecoration(
                                    color: accent.withValues(alpha: 0.16),
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: accent.withValues(alpha: 0.35),
                                    ),
                                  ),
                                  child: Icon(
                                    _iconData(),
                                    size: 20,
                                    color: accent,
                                  ),
                                ),
                              ),
                              SizedBox(width: tokens.space12),
                              Expanded(
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    if (widget.title != null &&
                                        widget.title!.trim().isNotEmpty) ...<Widget>[
                                      Text(
                                        widget.title!,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          color: tokens.textPrimary,
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                      const SizedBox(height: 2),
                                    ],
                                    Text(
                                      widget.message,
                                      maxLines: 3,
                                      overflow: TextOverflow.ellipsis,
                                      style: TextStyle(
                                        color: widget.title != null
                                            ? tokens.textSecondary
                                            : tokens.textPrimary,
                                        fontSize: 14,
                                        fontWeight: FontWeight.w600,
                                        height: 1.3,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              Semantics(
                                button: true,
                                label: 'Dismiss notification',
                                child: InkWell(
                                  key: const ValueKey<String>(
                                    'shaabyati-toast-dismiss',
                                  ),
                                  onTap: _dismissAnimated,
                                  borderRadius:
                                      BorderRadius.circular(tokens.radiusMd),
                                  child: SizedBox(
                                    width: 44,
                                    height: 44,
                                    child: Icon(
                                      Icons.close_rounded,
                                      size: 18,
                                      color: tokens.textMuted,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (!widget.disableAnimations)
                          AnimatedBuilder(
                            animation: _progressController,
                            builder: (BuildContext context, Widget? child) {
                              final double remaining =
                                  (1.0 - _progressController.value)
                                      .clamp(0.0, 1.0);
                              return Align(
                                alignment: AlignmentDirectional.centerStart,
                                child: FractionallySizedBox(
                                  widthFactor: remaining,
                                  child: Container(
                                    height: 3,
                                    decoration: BoxDecoration(
                                      color: accent,
                                      borderRadius: BorderRadius.circular(2),
                                    ),
                                  ),
                                ),
                              );
                            },
                          ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
