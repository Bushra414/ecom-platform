import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';

class SmartNetworkImage extends StatelessWidget {
  final String? imageUrl;
  final BoxFit fit;
  final double? width;
  final double? height;
  final Widget fallback;
  final bool skipGenericLogo;

  const SmartNetworkImage({
    super.key,
    required this.imageUrl,
    required this.fallback,
    this.fit = BoxFit.contain,
    this.width,
    this.height,
    this.skipGenericLogo = true,
  });

  @override
  Widget build(BuildContext context) {
    final trimmed = imageUrl?.trim();
    if (trimmed == null || trimmed.isEmpty) {
      return fallback;
    }

    final cleanPath = trimmed.toLowerCase().split('?').first;
    if (skipGenericLogo && cleanPath.endsWith('shaabyati-logo.svg')) {
      return fallback;
    }

    if (cleanPath.endsWith('.svg')) {
      return SvgPicture.network(
        trimmed,
        width: width,
        height: height,
        fit: fit,
        placeholderBuilder: (_) => fallback,
      );
    }

    return CachedNetworkImage(
      imageUrl: trimmed,
      width: width,
      height: height,
      fit: fit,
      errorWidget: (_, _, _) => fallback,
    );
  }
}
