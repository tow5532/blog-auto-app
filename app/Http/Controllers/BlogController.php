<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BlogController extends Controller
{
    /**
     * 메인 페이지를 렌더링합니다.
     */
    public function index()
    {
        return view('blog');
    }

    /**
     * OpenAI를 사용하여 블로그 콘텐츠를 생성하고 JSON을 반환합니다.
     */
    public function generate(Request $request)
    {
        // 1️⃣ 입력값 검증
        $request->validate([
            'topic' => 'required|string|max:255',
            'category' => 'required|string',
        ]);

        $topic = $request->input('topic');
        $uiCategory = $request->input('category');

        // 2️⃣ UI 카테고리 → AI 카테고리 매핑
        $categoryMap = [
            '맛집/여행'     => '가이드',
            '경제/비즈니스' => '가이드',
            'IT/테크'       => '가이드',
            '건강/라이프'   => '상품소개',
            '자기계발'     => '후기',
        ];

        $aiCategory = $categoryMap[$uiCategory] ?? '가이드';

        // 3️⃣ System Prompt
        $systemPrompt = <<<TEXT
너는 한국어 SEO 블로그 전문 작가다.
네이버 블로그에 바로 게시할 수 있는 고품질 글을 작성해야 한다.

규칙:
- 한국어로 작성
- 총 글자 수 1,500자 이상
- SEO 최적화 (H2, H3 구조 필수)
- 과장, 허위, 의료·법적 효능 단정 금지
- 자연스럽고 신뢰감 있는 정보 중심 톤 유지
- 노골적인 광고 문구 사용 금지
TEXT;

        // 4️⃣ User Prompt (샐럽 + 공식 URL 규칙 포함)
        $userPrompt = <<<TEXT
[블로그 글 작성 요청]

블로그 주제: {$topic}
카테고리: {$aiCategory}

아래 조건에 맞춰 블로그 글을 작성해줘.

1. 제목
- SEO를 고려한 제목 3개 제안

2. 본문 구성
- 도입부: 독자의 상황과 문제 공감
- 카테고리에 맞게 본문을 구성할 것

카테고리별 작성 가이드:
- 상품소개:
  · 핵심 특징
  · 이용 방식
  · 장점 및 차별점
  · 추천 대상
  · FAQ 2~3개

- 후기:
  · 실제 사용한 것처럼 자연스러운 경험 서술
  · 장점과 아쉬운 점
  · 추천 대상

- 가이드:
  · 단계별 설명
  · 초보자도 이해할 수 있게 작성
  · 주의사항 및 팁 포함

- 비교:
  · 다른 선택지와의 차이
  · 어떤 경우에 적합한지 정리

3. 마무리
- 글 전체 요약
- 자연스러운 행동 유도 문장(CTA) 2문장

4. 태그 생성
- 8~12개
- 모두 한글
- 띄어쓰기 없이 작성
- 중복 단어 제거
- 너무 포괄적인 단어 제외
- 브랜드명 또는 서비스명 포함 1~2개
- 출력 형식: #태그1 #태그2 #태그3 …

출력 순서:
1) 제목 3개
2) 본문
3) 태그

브랜드 및 링크 사용 가이드:
- 글 전체가 광고처럼 보이지 않도록 정보 중심으로 작성할 것
- 샐러드 쇼핑몰 또는 브랜드가 언급되는 경우,
  · 하나의 사례 또는 선택지로 자연스럽게 소개할 것
  · 과장된 표현, 직접적인 구매 유도 문구는 사용하지 말 것

- 브랜드 예시:
  · 샐럽(샐러드러브)

- 링크 사용 규칙:
  · 공식 홈페이지 주소는 글 하단 또는 마무리 부분에 1회만 안내
  · 링크는 정보 확인 목적의 문장으로만 사용
  · URL은 그대로 노출할 것

- 공식 홈페이지:
  https://saladlove.kr
TEXT;

        try {
            $apiKey = config('services.openai.key');

            if (!$apiKey) {
                return response()->json([
                    'error' => 'OpenAI API 키가 설정되지 않았습니다.'
                ], 500);
            }

            // 5️⃣ OpenAI API 호출 (비용 최적화 모델)
            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4.1-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                return response()->json([
                    'error' => $response->json()['error']['message'] ?? 'OpenAI API 호출 실패'
                ], 502);
            }

            $content = $response->json()['choices'][0]['message']['content'];

            // 6️⃣ 최소 마크다운 → HTML 변환 (줄바꿈 + 안전 처리)
            $content = $this->markdownToHtml($content);

            return response()->json([
                'success' => true,
                'content' => $content,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => '콘텐츠 생성 중 오류가 발생했습니다.'
            ], 500);
        }
    }

    private function markdownToHtml(string $text): string
    {
        $text = e($text);

        // 제목
        $text = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $text);
        $text = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $text);
        $text = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $text);

        // 구분선 ---
        $text = preg_replace('/^\-{3,}$/m', '<hr>', $text);

        // 리스트
        $text = preg_replace('/^- (.+)$/m', '<li>$1</li>', $text);
        $text = preg_replace('/(<li>.*<\/li>)/s', '<ul>$1</ul>', $text);

        // 줄바꿈
        return nl2br($text);
    }
}
