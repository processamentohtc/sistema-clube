# ADR 0012 — Confirmação de identidade por rosto

- **Data:** 2026-12-08
- **Status:** direção aceita. O contrato `ConfirmacaoDeIdentidade` existe desde a fase E4, com a senha como primeiro adaptador e a troca de senha como primeiro uso. O **adaptador facial não existe**; será feito quando houver um uso real.

## O que o clube quer
Confirmar que **quem está agindo é mesmo o associado ou dependente**, sem pedir senha: liberar um pedido no cardápio digital, inscrever-se em um evento. Não é para a catraca, e não há fornecedor nem equipamento. A ideia é uma biblioteca instalada no próprio servidor, **sem guardar a foto**, só o "código" do rosto.

## O que é o "código do rosto"
É um vetor de números calculado a partir da foto. Dois vetores próximos indicam a mesma pessoa. Guardar só o vetor é melhor do que guardar a foto, mas há três limites a conhecer:

1. **Continua sendo dado biométrico sensível** (LGPD, arts. 5º, II, e 11). Não guardar a foto reduz o risco; não dispensa as obrigações.
2. **Não funciona como o hash de uma senha.** O sistema precisa comparar vetores, então precisa conseguir lê-los. E já se mostrou possível reconstruir um rosto aproximado a partir do vetor.
3. **Não dá para trocar.** Senha vazada se troca; rosto, não.

## Decisão
1. **Confirmar é diferente de entrar.** Entrar é o `MeioDeAutenticacao` (ADR 0008). Aqui a porta é **`ConfirmacaoDeIdentidade`**: recebe quem a pessoa diz ser e a ação pretendida, e devolve confirmado, recusado ou indisponível. O caso de uso (pedido, inscrição) não sabe se foi rosto, PIN ou senha.
2. **Comparar com uma pessoa indicada (1:1), não procurar no clube inteiro (1:N).** Primeiro a pessoa é identificada (sessão aberta, carteirinha, QR code); depois o rosto confirma. Procurar em toda a base erra mais, confunde parentes e exige tratar o rosto de quem só passou na frente da câmera.
3. A confirmação vale para **uma ação**, por pouco tempo e uma única vez.
4. A biblioteca roda em um **serviço separado**, na rede do servidor, atrás do adaptador. O PHP envia a imagem e recebe só o resultado.
5. Os vetores ficam **cifrados, em armazenamento próprio**, com a chave fora do banco, e ligados à versão do modelo que os gerou. Trocar de biblioteca exige recadastrar. A foto é descartada logo após o cálculo e nunca vai para log ou auditoria.
6. **Prova de vida** é obrigatória. Sem ela, uma foto no celular engana o sistema.
7. **Sempre há alternativa** (PIN ou senha), sem constrangimento para quem não quiser usar o rosto.
8. Consentimento **específico**, separado do cadastro, revogável, com exclusão imediata do vetor. **Dependentes menores** exigem autorização do responsável (LGPD, art. 14).

## Alternativa mais simples para parte dos casos
No celular da própria pessoa, a **chave de acesso (passkey)** já usa o rosto ou a digital do aparelho e o clube não guarda biometria nenhuma. Atende o pedido e a inscrição feitos pelo celular. O reconhecimento próprio só é necessário em **equipamento compartilhado**, como um totem ou tablet no bar.

**Recomendação:** começar por chave de acesso e PIN. Incluir o reconhecimento próprio quando houver equipamento compartilhado.

## Antes de construir
- Avaliação jurídica e relatório de impacto (LGPD, art. 38).
- Conferir a licença da biblioteca **e a do modelo treinado**: são licenças separadas, e há modelos que proíbem uso comercial.
- Medir erros com pessoas reais do clube, inclusive idosos, e definir o limite de semelhança.
- Câmera no navegador exige HTTPS (ver ADR 0013) e liberação no cabeçalho `Permissions-Policy`, hoje fechado.
- Dependentes hoje não têm conta: será preciso identificá-los individualmente.
