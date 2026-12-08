import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

import '../../../core/localization/app_strings.dart';
import '../../../core/theme/shaabyati_tokens.dart';
import '../../../core/widgets/shaabyati_pressable.dart';

class HomeHeader extends StatefulWidget {
  final AppStrings strings;
  final bool isAr;
  final int unreadNotifications;
  final bool isScrolled;
  final VoidCallback onNotificationTap;
  final ValueChanged<String> onSearchSubmitted;
  final VoidCallback onBarcodeTap;

  const HomeHeader({
    super.key,
    required this.strings,
    required this.isAr,
    required this.unreadNotifications,
    this.isScrolled = false,
    required this.onNotificationTap,
    required this.onSearchSubmitted,
    required this.onBarcodeTap,
  });

  @override
  State<HomeHeader> createState() => _HomeHeaderState();
}

class _HomeHeaderState extends State<HomeHeader> {
  final TextEditingController _searchController = TextEditingController();
  final FocusNode _focusNode = FocusNode();
  bool _isSearchExpanded = false;

  @override
  void dispose() {
    _searchController.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  void _expandSearch() {
    if (_isSearchExpanded) return;
    setState(() => _isSearchExpanded = true);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _focusNode.requestFocus();
      }
    });
  }

  void _collapseSearch() {
    _focusNode.unfocus();
    _searchController.clear();
    if (_isSearchExpanded) {
      setState(() => _isSearchExpanded = false);
    }
  }

  void _submitSearch(String value) {
    final trimmed = value.trim();
    _collapseSearch();
    widget.onSearchSubmitted(trimmed);
  }

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;
    final bool disableAnimations = MediaQuery.disableAnimationsOf(context);
    final Duration duration =
        disableAnimations ? Duration.zero : tokens.durationStandard;
    final bool isDark = Theme.of(context).brightness == Brightness.dark;
    final Color backgroundColor =
        widget.isScrolled ? tokens.surfaceElevated : tokens.surfaceCanvas;

    return AnimatedContainer(
      key: const ValueKey<String>('home-header-container'),
      duration: duration,
      curve: Curves.easeOutCubic,
      padding: const EdgeInsetsDirectional.fromSTEB(16, 10, 12, 10),
      decoration: BoxDecoration(
        color: backgroundColor,
        border: Border(
          bottom: BorderSide(
            color:
                widget.isScrolled ? tokens.borderSubtle : Colors.transparent,
          ),
        ),
      ),
      child: Row(
        children: [
          AnimatedSize(
            duration: duration,
            curve: Curves.easeOutCubic,
            child: _isSearchExpanded
                ? const SizedBox.shrink()
                : Padding(
                    padding: const EdgeInsetsDirectional.only(end: 10),
                    child: SvgPicture.asset(
                      'assets/images/shaabyati-mark.svg',
                      key: const ValueKey<String>('home-header-logo'),
                      width: 32,
                      height: 32,
                      excludeFromSemantics: true,
                    ),
                  ),
          ),
          Expanded(
            child: AnimatedSwitcher(
              duration: duration,
              switchInCurve: Curves.easeOutCubic,
              switchOutCurve: Curves.easeInCubic,
              child: _isSearchExpanded
                  ? Container(
                      key: const ValueKey<String>('home-header-search-field'),
                      height: 44,
                      padding:
                          const EdgeInsetsDirectional.fromSTEB(12, 0, 4, 0),
                      decoration: BoxDecoration(
                        color: tokens.surfaceSubtle,
                        borderRadius: BorderRadius.circular(999),
                        border: Border.all(
                          color: tokens.brandAccent.withValues(alpha: 0.65),
                          width: 1.2,
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.search_rounded,
                            size: 20,
                            color: tokens.brandAccentText,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: TextField(
                              controller: _searchController,
                              focusNode: _focusNode,
                              textInputAction: TextInputAction.search,
                              onSubmitted: _submitSearch,
                              style: TextStyle(
                                fontSize: 14,
                                color: tokens.textPrimary,
                                fontWeight: FontWeight.w500,
                              ),
                              decoration: InputDecoration(
                                hintText: widget.strings.searchPlaceholder,
                                hintStyle: TextStyle(
                                  fontSize: 13.5,
                                  color: tokens.textMuted,
                                ),
                                border: InputBorder.none,
                                isDense: true,
                                contentPadding: EdgeInsets.zero,
                              ),
                            ),
                          ),
                          IconButton(
                            key: const ValueKey<String>('home-barcode-btn'),
                            onPressed: widget.onBarcodeTap,
                            constraints: const BoxConstraints(
                              minWidth: 38,
                              minHeight: 38,
                            ),
                            padding: EdgeInsets.zero,
                            tooltip: widget.strings.barcodeScanNotice,
                            icon: Icon(
                              Icons.qr_code_scanner_rounded,
                              size: 19,
                              color: isDark
                                  ? tokens.brandAccent
                                  : tokens.brandAccentText,
                            ),
                          ),
                          IconButton(
                            key: const ValueKey<String>(
                              'home-header-search-close',
                            ),
                            onPressed: _collapseSearch,
                            constraints: const BoxConstraints(
                              minWidth: 38,
                              minHeight: 38,
                            ),
                            padding: EdgeInsets.zero,
                            tooltip: widget.isAr ? 'إغلاق البحث' : 'Close search',
                            icon: Icon(
                              Icons.close_rounded,
                              size: 19,
                              color: tokens.textMuted,
                            ),
                          ),
                        ],
                      ),
                    )
                  : ShaabyatiPressable(
                      key: const ValueKey<String>('home-header-search-pill'),
                      semanticLabel: widget.strings.searchPlaceholder,
                      borderRadius: BorderRadius.circular(999),
                      minTouchTarget: false,
                      onPressed: _expandSearch,
                      child: Container(
                        height: 44,
                        padding: const EdgeInsetsDirectional.fromSTEB(
                          14,
                          0,
                          12,
                          0,
                        ),
                        decoration: BoxDecoration(
                          color: tokens.surfaceSubtle,
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(color: tokens.borderSubtle),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              Icons.search_rounded,
                              size: 20,
                              color: tokens.textMuted,
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                widget.strings.searchPlaceholder,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  fontSize: 13.5,
                                  color: tokens.textMuted,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
            ),
          ),
          const SizedBox(width: 6),
          // Notifications Icon with Unread Indicator (kept as-is)
          IconButton(
            key: const ValueKey<String>('home-notification-btn'),
            onPressed: widget.onNotificationTap,
            constraints: const BoxConstraints(minWidth: 48, minHeight: 48),
            padding: EdgeInsets.zero,
            tooltip: widget.unreadNotifications > 0
                ? '${widget.strings.notificationsTitle} (${widget.unreadNotifications})'
                : widget.strings.notificationsTitle,
            icon: Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: tokens.surfaceSubtle,
                shape: BoxShape.circle,
                border: Border.all(color: tokens.borderSubtle),
              ),
              child: Stack(
                alignment: Alignment.center,
                clipBehavior: Clip.none,
                children: [
                  Icon(
                    Icons.notifications_none_rounded,
                    size: 21,
                    color: tokens.textPrimary,
                  ),
                  if (widget.unreadNotifications > 0)
                    PositionedDirectional(
                      top: 8,
                      end: 8,
                      child: Container(
                        width: 8,
                        height: 8,
                        decoration: BoxDecoration(
                          color: tokens.brandAccent,
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: backgroundColor,
                            width: 1.5,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
