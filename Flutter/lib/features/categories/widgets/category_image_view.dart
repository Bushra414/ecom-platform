import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class CategoryImageView extends StatelessWidget {
  final String? imageUrl;
  final IconData fallbackIcon;
  final double size;
  final double iconSize;
  final Color iconColor;
  final BoxFit fit;
  final BorderRadius? borderRadius;

  const CategoryImageView({
    super.key,
    required this.imageUrl,
    required this.fallbackIcon,
    this.size = 44,
    this.iconSize = 22,
    required this.iconColor,
    this.fit = BoxFit.contain,
    this.borderRadius,
  });

  bool get _hasValidUrl {
    final url = imageUrl?.trim();
    if (url == null || url.isEmpty) return false;
    if (url.endsWith('shaabyati-logo.svg')) return false;
    return true;
  }

  @override
  Widget build(BuildContext context) {
    final fallback = Icon(
      fallbackIcon,
      size: iconSize,
      color: iconColor,
    );

    if (!_hasValidUrl) {
      return SizedBox(
        width: size,
        height: size,
        child: Center(child: fallback),
      );
    }

    final url = imageUrl!.trim();
    final isSvg = url.toLowerCase().split('?').first.endsWith('.svg');

    final Widget imageWidget = isSvg
        ? SvgPicture.network(
            url,
            width: size,
            height: size,
            fit: fit,
            placeholderBuilder: (_) => Center(child: fallback),
          )
        : CachedNetworkImage(
            imageUrl: url,
            width: size,
            height: size,
            fit: fit,
            placeholder: (_, _) => Center(child: fallback),
            errorWidget: (_, _, _) => Center(child: fallback),
          );

    if (borderRadius != null) {
      return ClipRRect(
        borderRadius: borderRadius!,
        child: SizedBox(
          width: size,
          height: size,
          child: imageWidget,
        ),
      );
    }

    return SizedBox(
      width: size,
      height: size,
      child: imageWidget,
    );
  }
}
