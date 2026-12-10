import 'package:dio/dio.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final Map<String, String> fieldErrors;

  const ApiException({
    required this.message,
    this.statusCode,
    this.fieldErrors = const {},
  });

  factory ApiException.fromDioException(
    DioException err, {
    bool isArabic = true,
  }) {
    final statusCode = err.response?.statusCode;
    final data = err.response?.data;

    if (data is Map) {
      final parsedFields = <String, String>{};
      final rawErrors = data['errors'];
      if (rawErrors is Map) {
        rawErrors.forEach((key, value) {
          final k = key.toString();
          if (value is List && value.isNotEmpty) {
            parsedFields[k] = value.first.toString();
          } else if (value != null) {
            parsedFields[k] = value.toString();
          }
        });
      }

      final message = data['message']?.toString() ??
          (parsedFields.isNotEmpty
              ? parsedFields.values.first
              : (isArabic ? 'حدث خطأ في الخادم' : 'Server error occurred'));

      return ApiException(
        message: message,
        statusCode: statusCode,
        fieldErrors: parsedFields,
      );
    }

    if (err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.receiveTimeout ||
        err.type == DioExceptionType.connectionError) {
      return ApiException(
        message: isArabic
            ? 'تعذر الاتصال بالخادم. تحقق من اتصال الإنترنت أو عنوان الخادم.'
            : 'Unable to connect to the server. Check your internet or server URL.',
        statusCode: statusCode,
      );
    }

    return ApiException(
      message: isArabic
          ? 'حدث خطأ غير متوقع. يرجى المحاولة مرة أخرى.'
          : 'An unexpected error occurred. Please try again.',
      statusCode: statusCode,
    );
  }

  @override
  String toString() => message;
}
