class UserModel {
  final String id;
  final String firstName;
  final String lastName;
  final String name;
  final String? email;
  final String? phone;
  final String locale;
  final String status;
  final bool emailVerified;
  final bool phoneVerified;
  final String? gender;
  final String? birthdate;
  final String? nationality;
  final List<String> roles;

  const UserModel({
    required this.id,
    this.firstName = '',
    this.lastName = '',
    required this.name,
    this.email,
    this.phone,
    this.locale = 'ar',
    this.status = 'active',
    this.emailVerified = false,
    this.phoneVerified = false,
    this.gender,
    this.birthdate,
    this.nationality,
    this.roles = const ['customer'],
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    final rawRoles = json['roles'];
    final parsedRoles = rawRoles is List
        ? rawRoles.map((e) => e.toString()).toList()
        : (json['role'] != null ? [json['role'].toString()] : <String>['customer']);

    final rawName = json['name']?.toString() ?? '';
    final nameParts = rawName.trim().split(RegExp(r'\s+'));
    final firstName = (json['first_name']?.toString() ?? '').trim().isNotEmpty
        ? json['first_name'].toString().trim()
        : (nameParts.isNotEmpty ? nameParts.first : '');
    final lastName = json['last_name'] != null
        ? json['last_name'].toString().trim()
        : (nameParts.length > 1 ? nameParts.sublist(1).join(' ') : '');

    return UserModel(
      id: json['id']?.toString() ?? '',
      firstName: firstName,
      lastName: lastName,
      name: rawName.isNotEmpty ? rawName : '$firstName $lastName'.trim(),
      email: json['email']?.toString(),
      phone: json['phone']?.toString(),
      locale: json['locale']?.toString() ?? 'ar',
      status: json['status']?.toString() ?? 'active',
      emailVerified: json['email_verified'] == true,
      phoneVerified: json['phone_verified'] == true,
      gender: json['gender']?.toString(),
      birthdate: json['birthdate']?.toString(),
      nationality: json['nationality']?.toString(),
      roles: parsedRoles,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'first_name': firstName,
      'last_name': lastName,
      'name': name,
      'email': email,
      'phone': phone,
      'locale': locale,
      'status': status,
      'email_verified': emailVerified,
      'phone_verified': phoneVerified,
      'gender': gender,
      'birthdate': birthdate,
      'nationality': nationality,
      'roles': roles,
    };
  }
}
