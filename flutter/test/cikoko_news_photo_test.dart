import 'package:cikoko/cikoko_news_photo.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:image/image.dart' as image;

void main() {
  test('news download converts PNG to JPEG at the original dimensions', () {
    final original = image.Image(width: 17, height: 37, numChannels: 4);
    final jpg = newsPhotoJpeg(image.encodePng(original));
    final converted = image.decodeJpg(jpg)!;
    expect((converted.width, converted.height), (17, 37));
    expect(converted.getPixel(0, 0).r, 255);
  });

  test('original JPEG is preserved', () {
    final jpg = image.encodeJpg(image.Image(width: 5, height: 10));
    expect(newsPhotoJpeg(jpg), same(jpg));
  });
}
