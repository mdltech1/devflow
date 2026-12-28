<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BadgeSeeder::class);

        $tagData = [
            ['name' => 'JavaScript', 'color' => '#f59e0b', 'description' => 'Questions sur JavaScript, ES6+, Node.js.'],
            ['name' => 'Python', 'color' => '#3b82f6', 'description' => 'Questions sur Python 3, bibliothèques et frameworks.'],
            ['name' => 'PHP', 'color' => '#8b5cf6', 'description' => 'Questions sur PHP, Composer et frameworks.'],
            ['name' => 'Vue.js', 'color' => '#10b981', 'description' => 'Questions sur Vue 3, Pinia, Vue Router.'],
            ['name' => 'Laravel', 'color' => '#ef4444', 'description' => 'Questions sur Laravel, Eloquent et l\'écosystème.'],
            ['name' => 'React', 'color' => '#06b6d4', 'description' => 'Questions sur React, hooks et bibliothèques.'],
            ['name' => 'TypeScript', 'color' => '#6366f1', 'description' => 'Questions sur TypeScript et ses types.'],
            ['name' => 'CSS', 'color' => '#ec4899', 'description' => 'Questions sur CSS, animations et responsive.'],
            ['name' => 'SQL', 'color' => '#14b8a6', 'description' => 'Questions sur SQL, requêtes et optimisation.'],
            ['name' => 'Docker', 'color' => '#0ea5e9', 'description' => 'Questions sur Docker, conteneurs et images.'],
            ['name' => 'Git', 'color' => '#f97316', 'description' => 'Questions sur Git, branches et workflows.'],
            ['name' => 'API REST', 'color' => '#84cc16', 'description' => 'Questions sur la conception d\'APIs REST.'],
        ];

        $tags = collect($tagData)->map(fn($t) =>
            Tag::firstOrCreate(['slug' => Tag::slugFor($t['name'])], $t)
        );

        // Les comptes de démonstration ont un mot de passe connu : jamais en production.
        if (app()->isProduction()) {
            return;
        }

        $users = collect([
            ['name' => 'Alice Martin',  'username' => 'alice',      'email' => 'alice@devflow.io',  'reputation' => 4521, 'bio' => 'Développeuse full-stack passionnée par Vue.js et Laravel.', 'location' => 'Paris, France'],
            ['name' => 'Bob Dupont',    'username' => 'bob_dev',    'email' => 'bob@devflow.io',    'reputation' => 2340, 'bio' => 'Backend developer, Python & PHP lover.',                  'location' => 'Lyon, France'],
            ['name' => 'Clara Nguyen',  'username' => 'clara_ng',   'email' => 'clara@devflow.io',  'reputation' => 8902, 'bio' => 'Senior frontend engineer. React & TypeScript addict.',    'location' => 'Bordeaux, France'],
            ['name' => 'David Lambert', 'username' => 'david_code', 'email' => 'david@devflow.io',  'reputation' => 1230, 'bio' => 'Étudiant en informatique, passionné de web.',              'location' => null],
            ['name' => 'Emma Beaumont', 'username' => 'emma_b',     'email' => 'emma@devflow.io',   'reputation' => 3670, 'bio' => 'DevOps engineer & cloud architect.',                       'location' => 'Nantes, France'],
        ])->map(fn($u) => User::create(array_merge($u, ['password' => bcrypt('password')])));

        $questionsData = [
            [
                'title' => 'Comment utiliser les Composables dans Vue 3 avec la Composition API ?',
                'body'  => "## Contexte\n\nJe travaille sur une application Vue 3 et je souhaite extraire de la logique réutilisable dans des composables.\n\nVoici ce que j'ai essayé :\n\n```javascript\n// useCounter.js\nimport { ref } from 'vue'\n\nexport function useCounter() {\n  const count = ref(0)\n  const increment = () => count.value++\n  const decrement = () => count.value--\n  return { count, increment, decrement }\n}\n```\n\nEst-ce la bonne approche ? Y a-t-il des bonnes pratiques à suivre ?",
                'tags'     => ['Vue.js', 'JavaScript'],
                'user_idx' => 0,
                'votes'    => 34,
                'views'    => 1240,
            ],
            [
                'title' => 'Quelle est la différence entre ref() et reactive() dans Vue 3 ?',
                'body'  => "Je suis confus entre `ref()` et `reactive()` dans la Composition API de Vue 3.\n\nQuand dois-je utiliser l'un plutôt que l'autre ?\n\n```javascript\nimport { ref, reactive } from 'vue'\n\nconst count = ref(0)       // ?\nconst state = reactive({}) // ?\n```",
                'tags'     => ['Vue.js', 'JavaScript'],
                'user_idx' => 3,
                'votes'    => 18,
                'views'    => 893,
            ],
            [
                'title' => 'Comment optimiser les requêtes Eloquent N+1 dans Laravel ?',
                'body'  => "## Problème\n\nJ'ai un problème de performance classique avec mes relations Eloquent. Quand j'affiche une liste de posts avec leurs auteurs, je génère une requête par post.\n\n```php\n\$posts = Post::all();\nforeach (\$posts as \$post) {\n    echo \$post->user->name; // N+1 ici !\n}\n```\n\nComment résoudre ce problème élégamment avec Laravel ?",
                'tags'     => ['Laravel', 'PHP', 'SQL'],
                'user_idx' => 1,
                'votes'    => 52,
                'views'    => 2100,
            ],
            [
                'title' => 'Comment typer correctement les props d\'un composant React avec TypeScript ?',
                'body'  => "Je développe un composant React avec TypeScript et je ne suis pas sûr de la meilleure façon de typer mes props.\n\n```tsx\ninterface Props {\n  title: string\n  count?: number\n  onClick: () => void\n}\n\nconst MyButton: React.FC<Props> = ({ title, count = 0, onClick }) => (\n  <button onClick={onClick}>{title} ({count})</button>\n)\n```\n\nEst-ce la bonne pratique ou faut-il éviter `React.FC` ?",
                'tags'     => ['React', 'TypeScript'],
                'user_idx' => 2,
                'votes'    => 27,
                'views'    => 1560,
            ],
            [
                'title' => 'Comment faire du CSS Grid responsive sans media queries ?',
                'body'  => "Je veux créer une grille CSS qui s'adapte automatiquement au nombre de colonnes selon l'espace disponible, **sans media queries**.\n\nJ'ai entendu parler de `auto-fill` et `minmax()` mais je ne comprends pas bien la différence.\n\n```css\n.grid {\n  display: grid;\n  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));\n}\n```\n\nComment ça marche exactement ?",
                'tags'     => ['CSS'],
                'user_idx' => 2,
                'votes'    => 43,
                'views'    => 3200,
            ],
            [
                'title' => 'Comment gérer l\'authentification JWT dans une API Laravel + Vue.js ?',
                'body'  => "## Architecture\n\nJe construis une SPA Vue.js avec un backend Laravel. Je souhaite utiliser Laravel Sanctum pour l'authentification.\n\nQuelles sont les meilleures pratiques pour :\n1. Stocker le token côté frontend\n2. Gérer le refresh token\n3. Protéger les routes Vue\n\nDes exemples de code seraient appréciés !",
                'tags'     => ['Laravel', 'Vue.js', 'API REST'],
                'user_idx' => 0,
                'votes'    => 61,
                'views'    => 4100,
            ],
            [
                'title' => 'Quelle est la différence entre Dockerfile CMD et ENTRYPOINT ?',
                'body'  => "Je construis des images Docker et je ne comprends pas bien la différence entre `CMD` et `ENTRYPOINT`.\n\n```dockerfile\n# Option 1\nCMD [\"node\", \"server.js\"]\n\n# Option 2\nENTRYPOINT [\"node\"]\nCMD [\"server.js\"]\n```\n\nQuand utiliser l'un ou l'autre ?",
                'tags'     => ['Docker'],
                'user_idx' => 4,
                'votes'    => 15,
                'views'    => 780,
            ],
            [
                'title' => 'Comment résoudre les conflits de merge dans Git efficacement ?',
                'body'  => "Je travaille en équipe et je me retrouve souvent avec des conflits de merge.\n\nVoici ce que je vois :\n\n```\n<<<<<<< HEAD\nvotre modification\n=======\nleur modification\n>>>>>>> feature/ma-branche\n```\n\nQuelles sont les meilleures stratégies pour éviter et résoudre ces conflits ?",
                'tags'     => ['Git'],
                'user_idx' => 3,
                'votes'    => 29,
                'views'    => 1870,
            ],
        ];

        $answersData = [
            "Excellente question ! La solution consiste à utiliser l'**eager loading** avec `with()`.\n\n```php\n\$posts = Post::with('user')->get();\n```\n\nCela génère seulement **2 requêtes SQL** au lieu de N+1. Vous pouvez aussi charger plusieurs relations :\n\n```php\n\$posts = Post::with(['user', 'tags', 'comments'])->get();\n```",
            "Voici la règle simple :\n\n- **`ref()`** → pour les valeurs primitives (string, number, boolean)\n- **`reactive()`** → pour les objets et tableaux complexes\n\n```javascript\nconst name = ref('Alice')  // primitif\nconst user = reactive({ id: 1, name: 'Alice' })  // objet\n```\n\nEn pratique, `ref()` est plus polyvalent car il accepte aussi les objets.",
            "La différence principale entre `CMD` et `ENTRYPOINT` :\n\n- **ENTRYPOINT** définit l'exécutable principal (ne peut pas être overridé facilement)\n- **CMD** définit les arguments par défaut (peut être overridé au runtime)\n\nBonne pratique recommandée :\n\n```dockerfile\nENTRYPOINT [\"node\"]\nCMD [\"server.js\"]\n```",
            "Pour les conflits Git, voici mes recommandations :\n\n1. **Merge souvent** depuis main pour rester à jour\n2. **Branches courtes** pour minimiser les divergences\n3. **Outil visuel** : VS Code intègre un excellent merge editor\n\n```bash\ngit config --global merge.tool vscode\ngit mergetool\n```",
            "Pour le CSS Grid responsive sans media queries, la technique moderne est :\n\n```css\n.grid {\n  display: grid;\n  grid-template-columns: repeat(auto-fill, minmax(min(100%, 250px), 1fr));\n  gap: 1.5rem;\n}\n```\n\nLa différence entre `auto-fill` et `auto-fit` : `auto-fit` collapse les colonnes vides et les étire pour remplir l'espace.",
        ];

        foreach ($questionsData as $qData) {
            $user = $users[$qData['user_idx']];
            $question = Question::create([
                'user_id'     => $user->id,
                'title'       => $qData['title'],
                'slug'        => Question::generateSlug($qData['title']),
                'body'        => $qData['body'],
                'views'       => $qData['views'],
                'votes_count' => $qData['votes'],
            ]);

            $tagIds = $tags->whereIn('name', $qData['tags'])->pluck('id');
            $question->tags()->sync($tagIds);
            Tag::whereIn('id', $tagIds)->increment('questions_count');

            $numAnswers = rand(1, 3);
            $firstAccepted = rand(0, 1);
            for ($i = 0; $i < $numAnswers; $i++) {
                $answerUser = $users->random();
                $isAccepted = ($i === 0 && $firstAccepted);
                $answer = Answer::create([
                    'question_id' => $question->id,
                    'user_id'     => $answerUser->id,
                    'body'        => $answersData[array_rand($answersData)],
                    'votes_count' => rand(0, 25),
                    'is_accepted' => $isAccepted,
                ]);
                if ($isAccepted) {
                    $question->update(['accepted_answer_id' => $answer->id]);
                }
            }

            $question->update(['answers_count' => $question->answers()->count()]);
        }
    }
}
