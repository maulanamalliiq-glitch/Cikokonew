import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:cikoko/api.dart';
void main(){
 test('JSON write confirmation is explicit and failed writes cannot be mistaken for success',(){
  List<int> bytes(Object value)=>utf8.encode(jsonEncode(value));
  expect(cikokoDecodeResponse(bytes({'ok':true,'id':12}),200,write:true)['id'],12);
  expect(cikokoDecodeResponse(bytes({'ok':false,'error':'Denied'}),200,write:true)['ok'],false);
  expect(()=>cikokoDecodeResponse(bytes({'id':12}),200,write:true),throwsA(isA<ApiError>()));
  expect(()=>cikokoDecodeResponse(bytes([1,2]),200,write:false),throwsA(isA<ApiError>()));
  expect(()=>cikokoDecodeResponse(utf8.encode('<html>bad gateway</html>'),502,write:true),throwsA(isA<FormatException>()));
  expect(cikokoDecodeResponse(bytes({'items':[]}),200,write:false)['items'],isEmpty);
 });
}