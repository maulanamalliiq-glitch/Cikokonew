import 'package:flutter/material.dart';

/// Label and accent for a distinct group of inputs or report results.
class CikokoSectionBand extends StatelessWidget {
  const CikokoSectionBand(this.title, {super.key, required this.icon, this.caption});

  final String title;
  final IconData icon;
  final String? caption;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colors = theme.colorScheme;
    return Semantics(
      header: true,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: DecoratedBox(
          decoration: BoxDecoration(
            color: colors.primaryContainer,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 11),
            child: Row(children: [
              Icon(icon, size: 20, color: colors.primary),
              const SizedBox(width: 9),
              Expanded(child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: theme.textTheme.titleMedium),
                  if (caption != null) Text(caption!, style: theme.textTheme.bodySmall),
                ],
              )),
            ]),
          ),
        ),
      ),
    );
  }
}
