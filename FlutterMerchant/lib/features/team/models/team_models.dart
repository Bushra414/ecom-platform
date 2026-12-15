import '../../finance/models/finance_models.dart';

class TeamMember {
  final int id;
  final int userId;
  final String name;
  final String? email;
  final String? phone;
  final String role; // owner | staff
  final String status; // active | suspended | invited
  final bool isOwner;
  final String? joinedAt;

  const TeamMember({
    required this.id,
    required this.userId,
    required this.name,
    this.email,
    this.phone,
    required this.role,
    required this.status,
    required this.isOwner,
    this.joinedAt,
  });

  factory TeamMember.fromJson(Map<String, dynamic> json) {
    return TeamMember(
      id: parseFinanceInt(json['id']),
      userId: parseFinanceInt(json['user_id']),
      name: (json['name'] ?? '').toString(),
      email: json['email']?.toString(),
      phone: json['phone']?.toString(),
      role: (json['role'] ?? 'staff').toString(),
      status: (json['status'] ?? 'active').toString(),
      isOwner: json['is_owner'] == true,
      joinedAt: json['joined_at']?.toString(),
    );
  }
}
