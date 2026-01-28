<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI 블로그 자동 생성기</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;700&display=swap');
        body { font-family: 'Noto+Sans+KR', sans-serif; }
        .prose h1 { font-size: 1.875rem; font-weight: 700; margin-top: 1.5rem; margin-bottom: 1rem; }
        .prose h2 { font-size: 1.5rem; font-weight: 700; margin-top: 1.5rem; margin-bottom: 0.75rem; }
        .prose h3 { font-size: 1.25rem; font-weight: 700; margin-top: 1.25rem; margin-bottom: 0.5rem; }
        .prose p { margin-bottom: 1rem; line-height: 1.75; }
        .prose ul { list-style-type: disc; margin-left: 1.5rem; margin-bottom: 1rem; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-4xl mx-auto py-12 px-4">
        <header class="text-center mb-12">
            <h1 class="text-4xl font-bold text-gray-900 mb-2">AI 블로그 자동 생성기</h1>
            <p class="text-gray-600">주제와 카테고리를 입력하면 SEO에 최적화된 블로그 글을 생성합니다.</p>
        </header>

        <main class="bg-white shadow-sm rounded-lg p-8 mb-8">
            <form id="generateForm" class="space-y-6">
                <div>
                    <label for="topic" class="block text-sm font-medium text-gray-700 mb-1">블로그 주제</label>
                    <input type="text" id="topic" name="topic" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                        placeholder="예: 서울 맛집 탐방 가이드, 2024년 재테크 전략 등">
                </div>

                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1">카테고리</label>
                    <select id="category" name="category" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        <option value="">카테고리를 선택하세요</option>
                        <option value="맛집/여행">맛집/여행</option>
                        <option value="경제/비즈니스">경제/비즈니스</option>
                        <option value="IT/테크">IT/테크</option>
                        <option value="건강/라이프">건강/라이프</option>
                        <option value="자기계발">자기계발</option>
                    </select>
                </div>

                <button type="submit" id="submitBtn"
                    class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-md hover:bg-blue-700 transition duration-200 disabled:bg-gray-400">
                    블로그 글 생성하기
                </button>
            </form>
        </main>

        <!-- 로딩 표시 -->
        <div id="loading" class="hidden text-center py-12">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mb-4"></div>
            <p class="text-gray-600">AI가 열심히 글을 작성하고 있습니다. 잠시만 기다려 주세요 (약 30~60초 소요)</p>
        </div>

        <!-- 결과 출력 섹션 -->
        <section id="resultSection" class="hidden">
            <div class="bg-white shadow-sm rounded-lg p-8">
                <div class="flex justify-between items-center mb-6 border-b pb-4">
                    <h2 class="text-2xl font-bold text-gray-900">생성된 콘텐츠</h2>
                    <button onclick="copyToClipboard()" class="text-sm text-blue-600 hover:underline">복사하기</button>
                </div>
                <div id="result" class="prose max-w-none text-gray-800 whitespace-pre-wrap">
                    <!-- 생성된 내용이 여기에 들어갑니다 -->
                </div>
            </div>
        </section>

        <!-- 에러 메시지 -->
        <div id="errorMessage" class="hidden mt-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-md">
        </div>
    </div>

    <script>
        document.getElementById('generateForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const topic = document.getElementById('topic').value;
            const category = document.getElementById('category').value;
            const submitBtn = document.getElementById('submitBtn');
            const loading = document.getElementById('loading');
            const resultSection = document.getElementById('resultSection');
            const resultDiv = document.getElementById('result');
            const errorMessage = document.getElementById('errorMessage');

            // 초기화
            errorMessage.classList.add('hidden');
            resultSection.classList.add('hidden');
            loading.classList.remove('hidden');
            submitBtn.disabled = true;

            try {
                const response = await fetch('/generate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ topic, category })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    // 마크다운 형태의 결과를 간단히 줄바꿈 처리하여 표시 (필요시 marked.js 등을 사용하거나 간단한 변환 적용)
                    // 가이드라인에 외부 JS 프레임워크 금지가 있으므로 기본적인 표시만 수행
                    resultDiv.innerHTML = data.content;
                    resultSection.classList.remove('hidden');
                    window.scrollTo({ top: resultSection.offsetTop, behavior: 'smooth' });
                } else {
                    throw new Error(data.error || '알 수 없는 오류가 발생했습니다.');
                }
            } catch (error) {
                errorMessage.textContent = error.message;
                errorMessage.classList.remove('hidden');
            } finally {
                loading.classList.add('hidden');
                submitBtn.disabled = false;
            }
        });

        function copyToClipboard() {
            const resultText = document.getElementById('result').textContent;
            navigator.clipboard.writeText(resultText).then(() => {
                alert('클립보드에 복사되었습니다.');
            }).catch(err => {
                console.error('복사 실패:', err);
            });
        }
    </script>
</body>
</html>
