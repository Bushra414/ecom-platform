import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../localization/app_strings.dart';
import '../theme/shaabyati_tokens.dart';
import 'shaabyati_pressable.dart';

class ShaabyatiCaptainAppBar extends StatelessWidget
    implements PreferredSizeWidget {
  const ShaabyatiCaptainAppBar({
    super.key,
    required this.strings,
    this.driverName,
    this.photoUrl,
    this.hasUnreadNotifications = true,
    this.onNotificationsTap,
    this.onAvatarTap,
  });

  final AppStrings strings;
  final String? driverName;
  final String? photoUrl;
  final bool hasUnreadNotifications;
  final VoidCallback? onNotificationsTap;
  final VoidCallback? onAvatarTap;

  @override
  Size get preferredSize => const Size.fromHeight(64);

  @override
  Widget build(BuildContext context) {
    final tokens = context.tokens;

    return Container(
      decoration: BoxDecoration(
        color: tokens.shellNeutral,
        border: Border(bottom: BorderSide(color: tokens.borderSubtle)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: EdgeInsets.symmetric(
            horizontal: tokens.space16,
            vertical: tokens.space8,
          ),
          child: Row(
            children: [
              // Shaabyati Awning & ش Brand Mark
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: tokens.surfaceElevated,
                  borderRadius: BorderRadius.circular(tokens.radiusMd),
                  border: Border.all(color: tokens.borderSubtle),
                ),
                clipBehavior: Clip.antiAlias,
                child: Column(
                  children: [
                    SizedBox(
                      height: 10,
                      child: Row(
                        children: List.generate(
                          5,
                          (i) => Expanded(
                            child: ColoredBox(
                              color: i.isEven
                                  ? tokens.brandAccent
                                  : tokens.textPrimary,
                            ),
                          ),
                        ),
                      ),
                    ),
                    Expanded(
                      child: Center(
                        child: Text(
                          'ش',
                          style: GoogleFonts.cairo(
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: tokens.textPrimary,
                            height: 1.0,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(width: tokens.space8),
              Expanded(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      strings.brandShortName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: tokens.textPrimary,
                        height: 1.2,
                      ),
                    ),
                    Text(
                      strings.captainSubtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                        color: tokens.textSecondary,
                        height: 1.2,
                      ),
                    ),
                  ],
                ),
              ),
              ShaabyatiPressable(
                key: const ValueKey<String>('captain-notifications-btn'),
                onPressed: onNotificationsTap,
                child: Center(
                  child: Stack(
                    clipBehavior: Clip.none,
                    children: [
                      Container(
                        width: 36,
                        height: 36,
                        decoration: BoxDecoration(
                          color: tokens.surfaceElevated,
                          shape: BoxShape.circle,
                          border: Border.all(color: tokens.borderSubtle),
                        ),
                        child: Icon(
                          Icons.notifications_outlined,
                          size: 20,
                          color: tokens.textSecondary,
                        ),
                      ),
                      if (hasUnreadNotifications)
                        Positioned(
                          top: 6,
                          right: 6,
                          child: Container(
                            width: 8,
                            height: 8,
                            decoration: BoxDecoration(
                              color: tokens.brandAccent,
                              shape: BoxShape.circle,
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
              SizedBox(width: tokens.space4),
              ShaabyatiPressable(
                key: const ValueKey<String>('captain-avatar-btn'),
                onPressed: onAvatarTap,
                child: Center(
                  child: Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(
                      color: tokens.surfaceContainer,
                      shape: BoxShape.circle,
                      border: Border.all(color: tokens.borderSubtle),
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: (photoUrl != null && photoUrl!.isNotEmpty)
                        ? Image.network(
                            photoUrl!,
                            fit: BoxFit.cover,
                            errorBuilder: (_, _, _) => _AvatarInitials(
                              name: driverName,
                              color: tokens.brandAccentText,
                            ),
                          )
                        : _AvatarInitials(
                            name: driverName,
                            color: tokens.brandAccentText,
                          ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _AvatarInitials extends StatelessWidget {
  const _AvatarInitials({this.name, required this.color});

  final String? name;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final trimmed = (name ?? '').trim();
    final letter = trimmed.isNotEmpty ? trimmed.characters.first : 'C';
    return Center(
      child: Text(
        letter.toUpperCase(),
        style: TextStyle(
          fontSize: 14,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}
