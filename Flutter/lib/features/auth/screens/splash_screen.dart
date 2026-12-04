import 'package:flutter/material.dart';
import 'package:flutter_svg/flutter_svg.dart';
import '../../../core/widgets/shaabyati_loader.dart';

class SplashScreen extends StatelessWidget {
  const SplashScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            SvgPicture.asset(
              'assets/images/shaabyati-mark.svg',
              width: 84,
              height: 84,
            ),
            const SizedBox(height: 24),
            const ShaabyatiLoader(),
          ],
        ),
      ),
    );
  }
}
