// 可通过 node --experimental-strip-types --test tests/badgeBackground.test.mjs 独立运行。
import assert from 'node:assert/strict';
import test from 'node:test';
import { parseBackground, serializeBackground, backgroundStyle, decorationStyle } from '../src/common/helpers/badgeBackground.ts';

test('两种方向和两至四色往返一致', () => {
  for (const [direction, axis] of [['H', 'right'], ['V', 'bottom']]) {
    for (let n = 2; n <= 4; n++) {
      const colors = ['#FF0000', '#00FF00', '#0000FF', '#FFFFFF'].slice(0, n);
      const value = [direction, ...colors].join('|');
      assert.deepEqual(parseBackground(value.toLowerCase()), { direction, colors });
      assert.equal(serializeBackground(parseBackground(value)), value);
      assert.deepEqual(backgroundStyle(value), {
        backgroundColor: colors[0],
        backgroundImage: `linear-gradient(to ${axis}, ${colors.join(', ')})`,
      });
    }
  }
});

test('保留旧版纯色和用户卡片默认样式', () => {
  assert.equal(serializeBackground(parseBackground('#aBc')), '#AABBCC');
  assert.deepEqual(decorationStyle(), {});
  assert.equal(backgroundStyle('#abc').backgroundImage, 'none');
  assert.equal(serializeBackground({ direction: 'solid', colors: ['#000', '#123'] }), '#000000');
});

test('拒绝原始 CSS、越界色数和未知方向', () => {
  for (const value of ['url(https://example.invalid)', 'H|#000000', 'V|#abc|#fff', 'X|#AAAAAA|#BBBBBB',
    'H|#111111|#222222|#333333|#444444|#555555', null, 0]) {
    assert.equal(backgroundStyle(value).backgroundImage, 'none');
  }
  assert.equal(serializeBackground({ direction: 'H', colors: ['#000', 'url(x)'] }), null);
});
